<?php

namespace App\Services;

use App\Enums\PeminjamanStatus;
use App\Models\DataAsetKolektif;
use App\Models\DataAsetUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class DataAsetService
{
    /**
     * Get paginated assets with search functionality
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getPaginatedAsets(array $filters = []): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $perPage = $filters['per_page'] ?? 10;
        $departmentId = $filters['department_id'] ?? null;
        $subDepartmentId = $filters['sub_department_id'] ?? null;
        $allowedDepartmentIds = $filters['allowed_department_ids'] ?? null;

        $query = DataAsetKolektif::with(['kategori', 'lokasi', 'kondisi', 'pengelola', 'department'])
            ->withCount('units')
            ->orderBy('created_at', 'desc');

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                // Tidak ada departemen yang boleh diakses -> hasil kosong
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('department_id', $allowedDepartmentIds);
            }
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_aset', 'like', "%$search%")
                  ->orWhere('kode_aset', 'like', "%$search%")
                  ->orWhereHas('kategori', function($k) use ($search) {
                      $k->where('nama_kategori', 'like', "%$search%");
                  })
                  ->orWhereHas('lokasi', function($l) use ($search) {
                      $l->where('nama_lokasi', 'like', "%$search%");
                  })
                  ->orWhereHas('pengelola', function($p) use ($search) {
                      $p->where('nama_pengelola', 'like', "%$search%");
                  })
                  ->orWhereHas('units', function($u) use ($search) {
                      $u->where('kode_unit', 'like', "%$search%");
                  });
            });
        }

        if ($subDepartmentId) {
            $query->where('department_id', $subDepartmentId);
        } elseif ($departmentId) {
            // Get all sub-department IDs under this parent
            $subDeptIds = \App\Models\Department::where('parent_id', $departmentId)->pluck('id')->toArray();
            $query->where(function($q) use ($departmentId, $subDeptIds) {
                $q->where('department_id', $departmentId)
                  ->orWhereIn('department_id', $subDeptIds);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get asset by ID with relationships
     *
     * @param int $id
     * @return DataAsetKolektif
     */
    public function getAsetById(int $id): DataAsetKolektif
    {
        return DataAsetKolektif::with(['kategori', 'lokasi', 'kondisi', 'pengelola', 'department', 'pemilik'])
            ->findOrFail($id);
    }

    /**
     * Create a new asset
     *
     * @param array $data
     * @return DataAsetKolektif
     */
    public function createAset(array $data): DataAsetKolektif
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normalizeOwnershipFields($data);

            // Generate Kode Aset if not provided
            if (empty($data['kode_aset'])) {
                $data['kode_aset'] = $this->generateKodeAset($data);
            }

            $aset = DataAsetKolektif::create($data);
            $this->syncUnits($aset);
            $this->clearRelatedCache();
            return $aset;
        });
    }

    /**
     * Generate Kode Aset based on church standard
     * Format: [Lokasi:2][Usage:1][GroupType:1][Pengelola:6][Sequence:5]
     *
     * @param array $data
     * @return string
     */
    public function generateKodeAset(array $data): string
    {
        $lokasi = \App\Models\MasterLokasi::find($data['lokasi_id']);
        $pengelola = \App\Models\MasterPengelola::find($data['pengelola_id']);

        $partLokasi = str_pad(str_replace([' ', '-'], '', $lokasi->kode_lokasi ?? '00'), 2, '0', STR_PAD_RIGHT);
        $partUsage = 'A'; // Fixed A for Asset
        $partGroupType = ($data['tipe_grup'] ?? 'individual') === 'individual' ? 'S' : 'C';
        
        $rawPengelolaCode = str_replace([' ', '-'], '', $pengelola->kode_pengelola ?? '00');
        $partPengelola = str_pad($rawPengelolaCode, 6, '0', STR_PAD_RIGHT);

        $prefix = $partLokasi . $partUsage . $partGroupType . $partPengelola;

        $lastNumber = DataAsetKolektif::withTrashed()
            ->where('kode_aset', 'like', $prefix . '%')
            ->orderBy('kode_aset', 'desc')
            ->first();

        if ($lastNumber) {
            $currentSeq = (int) substr($lastNumber->kode_aset, -5);
            $nextSeq = $currentSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Update an existing asset
     *
     * @param int $id
     * @param array $data
     * @return DataAsetKolektif
     */
    public function updateAset(int $id, array $data): DataAsetKolektif
    {
        return DB::transaction(function () use ($id, $data) {
            $aset = DataAsetKolektif::findOrFail($id);
            if (array_key_exists('status_kepemilikan', $data)) {
                $data = $this->normalizeOwnershipFields($data);
            }
            $aset->update($data);
            $this->syncUnits($aset);
            $this->clearRelatedCache();
            return $aset;
        });
    }

    private function normalizeOwnershipFields(array $data): array
    {
        $status = $data['status_kepemilikan'] ?? DataAsetKolektif::KEPEMILIKAN_GEREJA;
        $data['status_kepemilikan'] = $status;

        if ($status !== DataAsetKolektif::KEPEMILIKAN_PRIBADI) {
            $data['pemilik_user_id'] = null;
            $data['nama_pemilik'] = null;
            $data['kontak_pemilik'] = null;

            return $data;
        }

        if (!empty($data['pemilik_user_id']) && empty($data['nama_pemilik'])) {
            $owner = \App\Models\User::find((int) $data['pemilik_user_id']);
            if ($owner) {
                $data['nama_pemilik'] = $owner->name;
            }
        }

        return $data;
    }

    /**
     * Sinkronkan jumlah unit (data_aset_units) dengan jumlah barang aset.
     *
     * Target jumlah unit = jumlah_barang + jumlah yang sedang dipinjam,
     * karena saat serah terima peminjaman `jumlah_barang` dikurangi sementara,
     * padahal unit fisiknya tetap milik gereja.
     *
     * - Jika unit kurang: buat unit baru dengan nomor urut lanjutan
     *   (nomor unit yang pernah dihapus tidak dipakai ulang, agar label QR lama tidak tertukar).
     * - Jika unit lebih: hapus unit dengan prioritas status dimusnahkan -> hilang -> tersedia,
     *   mulai dari nomor urut terbesar. Unit yang dipinjam / dalam perbaikan tidak dihapus.
     *
     * @throws ValidationException jika unit yang bisa dihapus tidak mencukupi
     */
    public function syncUnits(DataAsetKolektif $aset): void
    {
        DB::transaction(function () use ($aset) {
            // Kunci baris aset agar dua proses sinkronisasi tidak berjalan bersamaan
            DataAsetKolektif::whereKey($aset->id)->lockForUpdate()->value('id');

            $target = max(0, (int) $aset->jumlah_barang + $this->getQuantityOnLoan($aset->id));
            $current = DataAsetUnit::where('data_aset_kolektif_id', $aset->id)->count();

            if ($current < $target) {
                $this->createUnits($aset, $target - $current);
            } elseif ($current > $target) {
                $this->removeUnits($aset, $current - $target);
            }
        });
    }

    /**
     * Update data satu unit (status, kondisi, catatan, foto).
     */
    public function updateUnit(int $unitId, array $data): DataAsetUnit
    {
        $unit = DataAsetUnit::findOrFail($unitId);

        $allowed = array_intersect_key($data, array_flip([
            'status', 'kondisi_id', 'catatan_khusus', 'gambar_unit_base64',
        ]));

        $unit->update($allowed);

        return $unit;
    }

    /**
     * Jumlah unit aset yang sedang berada di tangan peminjam
     * (sudah serah terima, belum dikembalikan).
     */
    public function getQuantityOnLoan(int $asetId): int
    {
        return (int) \App\Models\TransaksiPeminjamanItem::query()
            ->join('transaksi_peminjaman', 'transaksi_peminjaman_items.transaksi_peminjaman_id', '=', 'transaksi_peminjaman.id')
            ->where('transaksi_peminjaman_items.data_aset_kolektif_id', $asetId)
            ->whereNull('transaksi_peminjaman.deleted_at')
            ->whereNull('transaksi_peminjaman_items.returned_at')
            ->whereIn('transaksi_peminjaman.status', [
                PeminjamanStatus::DIPINJAM->value,
                PeminjamanStatus::TERLAMBAT->value,
            ])
            ->sum('transaksi_peminjaman_items.jumlah');
    }

    private function createUnits(DataAsetKolektif $aset, int $count): void
    {
        $prefix = $aset->kode_aset ?: ('AST-' . $aset->id);

        // Termasuk unit yang sudah dihapus (soft delete), supaya kode_unit tidak pernah dipakai ulang
        $lastNomor = (int) DataAsetUnit::withTrashed()
            ->where('data_aset_kolektif_id', $aset->id)
            ->max('nomor_urut');

        $now = now();
        $userId = Auth::id();
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $nomor = $lastNomor + $i;
            $rows[] = [
                'data_aset_kolektif_id' => $aset->id,
                'kode_unit' => $prefix . '-' . sprintf('%03d', $nomor),
                'nomor_urut' => $nomor,
                'kondisi_id' => $aset->kondisi_id,
                'status' => DataAsetUnit::STATUS_TERSEDIA,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DataAsetUnit::insert($chunk);
        }
    }

    private function removeUnits(DataAsetKolektif $aset, int $count): void
    {
        $statusOrder = DataAsetUnit::REMOVABLE_STATUSES;

        $removable = DataAsetUnit::where('data_aset_kolektif_id', $aset->id)
            ->whereIn('status', $statusOrder)
            ->get(['id', 'status', 'nomor_urut'])
            ->sortBy([
                fn ($a, $b) => array_search($a->status, $statusOrder, true) <=> array_search($b->status, $statusOrder, true),
                fn ($a, $b) => $b->nomor_urut <=> $a->nomor_urut,
            ])
            ->take($count);

        if ($removable->count() < $count) {
            throw ValidationException::withMessages([
                'jumlah_barang' => "Jumlah barang tidak bisa dikurangi sebanyak {$count} unit karena hanya {$removable->count()} unit yang berstatus tersedia/hilang/dimusnahkan. Unit yang sedang dipinjam atau dalam perbaikan tidak bisa dihapus.",
            ]);
        }

        $ids = $removable->pluck('id')->all();

        DataAsetUnit::whereIn('id', $ids)->update([
            'deleted_by' => Auth::id(),
            'deleted_at' => now(),
        ]);
    }

    /**
     * Delete an asset
     *
     * @param int $id
     * @return bool
     */
    public function deleteAset(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $aset = DataAsetKolektif::findOrFail($id);
            $result = $aset->delete();
            $this->clearRelatedCache();
            return $result;
        });
    }

    /**
     * Get dashboard statistics
     *
     * @return array
     */
    public function getDashboardStats(): array
    {
        return Cache::remember('dashboard_stats', 3600, function () {
            return [
                'total_aset' => DataAsetKolektif::sum('jumlah_barang'),
                'total_nilai' => DataAsetKolektif::sum('nilai_pengadaan_total'),
                'total_record' => DataAsetKolektif::count(),
                'distribusi_kondisi' => $this->getDistribusiKondisi(),
                'distribusi_kategori' => $this->getDistribusiKategori(),
            ];
        });
    }

    /**
     * Get monthly asset addition trend for the last N months.
     * Menghitung tren penambahan aset per bulan untuk ditampilkan di dashboard.
     *
     * @param int $months Jumlah bulan ke belakang
     * @return array{labels: string[], values: int[]}
     */
    public function getMonthlyTrend(int $months = 12): array
    {
        $startMonth = now()->startOfMonth()->subMonths($months - 1);

        $monthlyRaw = DataAsetKolektif::query()
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as bulan, SUM(jumlah_barang) as total_barang")
            ->where('created_at', '>=', $startMonth)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->pluck('total_barang', 'bulan');

        $labels = [];
        $values = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $labels[] = $month->isoFormat('MMM YY');
            $values[] = (int) ($monthlyRaw[$month->format('Y-m')] ?? 0);
        }

        return compact('labels', 'values');
    }

    /**
     * Get asset distribution by condition
     *
     * @return \Illuminate\Support\Collection
     */
    private function getDistribusiKondisi()
    {
        return DataAsetKolektif::select('kondisi_id', DB::raw('count(*) as total'))
            ->with('kondisi')
            ->groupBy('kondisi_id')
            ->get();
    }

    /**
     * Get asset distribution by category (top 5)
     *
     * @return \Illuminate\Support\Collection
     */
    private function getDistribusiKategori()
    {
        return DataAsetKolektif::select('kategori_id', DB::raw('count(*) as total'))
            ->with('kategori')
            ->groupBy('kategori_id')
            ->orderByDesc('total')
            ->take(5)
            ->get();
    }

    /**
     * Clear related cache
     *
     * @return void
     */
    private function clearRelatedCache(): void
    {
        Cache::forget('dashboard_stats');
        Cache::forget('active_kategoris');
        Cache::forget('active_lokasis');
        Cache::forget('active_kondisis');
        Cache::forget('active_pengelolas');
    }
}
