<?php

namespace App\Imports;

use App\Models\User;
use App\Services\DataAsetService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class DataAsetSheetImport implements ToCollection, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    protected int $imported = 0;
    protected int $skipped = 0;
    protected array $errors = [];

    public function __construct(protected ?User $user = null)
    {
    }

    public function collection(Collection $rows): void
    {
        $service = app(DataAsetService::class);

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;

                if (empty($row['nama_aset'])) {
                    $this->skipped++;
                    continue;
                }

                $kategoriId = $this->resolveForeignKey('master_kategori', 'nama_kategori', $row['kategori'] ?? null);
                if (!$kategoriId) {
                    $this->errors[] = "Baris {$rowNumber}: Kategori '{$row['kategori']}' tidak ditemukan.";
                    $this->skipped++;
                    continue;
                }

                $lokasiId = $this->resolveForeignKey('master_lokasi', 'nama_lokasi', $row['lokasi'] ?? null);
                if (!$lokasiId) {
                    $this->errors[] = "Baris {$rowNumber}: Lokasi '{$row['lokasi']}' tidak ditemukan.";
                    $this->skipped++;
                    continue;
                }

                $kondisiId = $this->resolveForeignKey('master_kondisi', 'nama_kondisi', $row['kondisi'] ?? null);
                if (!$kondisiId) {
                    $this->errors[] = "Baris {$rowNumber}: Kondisi '{$row['kondisi']}' tidak ditemukan.";
                    $this->skipped++;
                    continue;
                }

                $pengelolaId = $this->resolveForeignKey('master_pengelola', 'nama_pengelola', $row['pengelola'] ?? null);
                if (!$pengelolaId) {
                    $this->errors[] = "Baris {$rowNumber}: Pengelola '{$row['pengelola']}' tidak ditemukan.";
                    $this->skipped++;
                    continue;
                }

                $departmentId = null;
                if (!empty($row['departemen'])) {
                    $departmentId = $this->resolveForeignKey('departments', 'name', $row['departemen'], checkSoftDelete: true);
                }

                // Jika Admin Divisi mengimpor, pastikan aset hanya masuk ke divisi yang diizinkan
                if ($this->user && $this->user->isAdminDivisi()) {
                    $allowedDepartmentIds = $this->user->getAllowedDepartmentIds() ?? [];
                    if ($departmentId === null) {
                        $departmentId = $this->user->department_id;
                    }
                    if (!$departmentId || !in_array((int) $departmentId, $allowedDepartmentIds, true)) {
                        $this->errors[] = "Baris {$rowNumber}: Anda hanya dapat mengimpor aset untuk divisi Anda ({$this->user->getDivisionScopeLabel()}).";
                        $this->skipped++;
                        continue;
                    }
                }

                $jumlah = max(1, (int) ($row['jumlah_barang'] ?? 1));
                $nilaiPerUnit = (float) ($row['nilai_pengadaan_per_unit'] ?? 0);
                $nilaiTotal = (float) ($row['nilai_pengadaan_total'] ?? 0);

                if ($nilaiTotal <= 0 && $nilaiPerUnit > 0) {
                    $nilaiTotal = $nilaiPerUnit * $jumlah;
                } elseif ($nilaiPerUnit <= 0 && $nilaiTotal > 0) {
                    $nilaiPerUnit = $nilaiTotal / $jumlah;
                }

                $tipeGrup = !empty($row['tipe_grup'])
                    ? strtolower(trim((string) $row['tipe_grup']))
                    : ($jumlah > 1 ? 'grup' : 'individual');

                $data = [
                    'nama_aset' => trim((string) $row['nama_aset']),
                    'kategori_id' => $kategoriId,
                    'deskripsi_aset' => $row['deskripsi_aset'] ?? null,
                    'ukuran' => $row['ukuran'] ?? null,
                    'deskripsi_ukuran_bentuk' => $row['deskripsi_ukuran_bentuk'] ?? null,
                    'lokasi_id' => $lokasiId,
                    'kegunaan' => $row['kegunaan'] ?? null,
                    'keterangan_kegunaan' => $row['keterangan_kegunaan'] ?? null,
                    'jumlah_barang' => $jumlah,
                    'tipe_grup' => in_array($tipeGrup, ['individual', 'set', 'grup'], true) ? $tipeGrup : 'individual',
                    'tipe_grup_v2' => $jumlah > 1 ? 'Collective' : 'Singular',
                    'keterangan_tipe_grup' => $row['keterangan_tipe_grup'] ?? null,
                    'nilai_budget' => $row['nilai_budget'] ?? $row['budget'] ?? null,
                    'sumber_dana' => $row['sumber_dana'] ?? null,
                    'keterangan_budget' => $row['keterangan_budget'] ?? null,
                    'pengelola_id' => $pengelolaId,
                    'tahun_pengadaan' => (int) ($row['tahun_pengadaan'] ?? date('Y')),
                    'nilai_pengadaan_total' => $nilaiTotal,
                    'nilai_pengadaan_per_unit' => $nilaiPerUnit,
                    'kondisi_id' => $kondisiId,
                    'catatan' => $row['catatan'] ?? null,
                    'department_id' => $departmentId,
                    'is_active' => true,
                ];

                // createAset otomatis memanggil syncUnits() -> membuat QR per unit 1-per-1 sesuai jumlah_barang
                $service->createAset($data);
                $this->imported++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rules(): array
    {
        return [
            'nama_aset' => 'required|string|max:200',
            'kategori' => 'required|string',
            'lokasi' => 'required|string',
            'kondisi' => 'required|string',
            'pengelola' => 'required|string',
            'jumlah_barang' => 'nullable|integer|min:1',
            'tahun_pengadaan' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'nilai_pengadaan_total' => 'nullable|numeric|min:0',
            'nilai_pengadaan_per_unit' => 'nullable|numeric|min:0',
        ];
    }

    public function getImportedCount(): int
    {
        return $this->imported;
    }

    public function getSkippedCount(): int
    {
        return $this->skipped;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function resolveForeignKey(string $table, string $column, ?string $value, bool $checkSoftDelete = false): ?int
    {
        if (empty($value)) {
            return null;
        }

        $value = trim($value);

        // Prioritaskan exact match terlebih dahulu
        $exactQuery = DB::table($table)->where($column, $value);
        if ($checkSoftDelete) {
            $exactQuery->whereNull('deleted_at');
        }
        $exactId = $exactQuery->value('id');
        if ($exactId) {
            return (int) $exactId;
        }

        // Fallback partial match
        $likeQuery = DB::table($table)->where($column, 'like', "%{$value}%");
        if ($checkSoftDelete) {
            $likeQuery->whereNull('deleted_at');
        }
        $likeId = $likeQuery->value('id');

        return $likeId ? (int) $likeId : null;
    }
}
