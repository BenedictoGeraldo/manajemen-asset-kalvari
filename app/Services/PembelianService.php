<?php

namespace App\Services;

use App\Models\DataAsetKolektif;
use App\Models\TransaksiPembelian;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class PembelianService
{
    public function getPaginatedPembelian(array $filters = []): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $status = $filters['status'] ?? null;
        $creatorId = $filters['creator_id'] ?? null;
        $allowedDepartmentIds = $filters['allowed_department_ids'] ?? null;
        $perPage = $filters['per_page'] ?? 10;

        $query = TransaksiPembelian::with(['items', 'department', 'approver', 'creator'])
            ->orderBy('tanggal_pembelian', 'desc')
            ->orderBy('created_at', 'desc')
            ->search($search);

        if ($status) {
            $query->where('status', $status);
        }

        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('department_id', $allowedDepartmentIds);
            }
        }

        if ($creatorId) {
            $query->where('created_by', $creatorId);
        }

        return $query->paginate($perPage);
    }

    public function getById(int $id): TransaksiPembelian
    {
        return TransaksiPembelian::with([
            'items.kategori',
            'items.lokasi',
            'items.kondisi',
            'items.pengelola',
            'items.asetKolektif',
            'approver',
            'rejecter',
            'department',
            'creator',
        ])->findOrFail($id);
    }

    public function create(array $data, ?int $userId = null): TransaksiPembelian
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $userId) {
                    $items = $data['items'];
                    unset($data['items']);

                    $totalNilai = $this->calculateTotal($items);

                    $creatorDepartmentId = null;
                    if ($userId) {
                        $user = \App\Models\User::find($userId);
                        $creatorDepartmentId = $user?->department_id;
                    }

                    $pembelian = TransaksiPembelian::create([
                        ...$data,
                        'department_id' => $creatorDepartmentId,
                        'status' => 'diajukan',
                        'nomor_pembelian' => $this->generateNomorPembelian($data['tanggal_pembelian']),
                        'total_nilai' => $totalNilai,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    foreach ($items as $item) {
                        $pembelian->items()->create([
                            ...$item,
                            'subtotal' => (float) $item['jumlah'] * (float) $item['harga_satuan'],
                        ]);
                    }

                    return $pembelian->load('items');
                });
            } catch (QueryException $e) {
                if (!$this->isDuplicateNomorPembelianException($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat transaksi pembelian karena bentrok nomor pembelian.');
    }

    public function update(int $id, array $data, ?int $userId = null): TransaksiPembelian
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $pembelian = TransaksiPembelian::with('items')->findOrFail($id);

            if (in_array($pembelian->status, ['disetujui', 'ditolak'])) {
                throw new \RuntimeException('Transaksi yang sudah ' . $pembelian->status . ' tidak dapat diubah.');
            }

            $items = $data['items'];
            unset($data['items']);

            $totalNilai = $this->calculateTotal($items);

            $pembelian->update([
                ...$data,
                'total_nilai' => $totalNilai,
                'updated_by' => $userId,
            ]);

            $pembelian->items()->delete();
            foreach ($items as $item) {
                $pembelian->items()->create([
                    ...$item,
                    'subtotal' => (float) $item['jumlah'] * (float) $item['harga_satuan'],
                ]);
            }

            return $pembelian->load('items');
        });
    }

    public function delete(int $id, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($id, $userId) {
            $pembelian = TransaksiPembelian::findOrFail($id);

            if (in_array($pembelian->status, ['disetujui', 'ditolak'])) {
                throw new \RuntimeException('Transaksi yang sudah ' . $pembelian->status . ' tidak dapat dihapus.');
            }

            $pembelian->update(['deleted_by' => $userId]);
            return (bool) $pembelian->delete();
        });
    }

    public function reject(int $id, string $alasan, int $userId): TransaksiPembelian
    {
        return DB::transaction(function () use ($id, $alasan, $userId) {
            $pembelian = TransaksiPembelian::findOrFail($id);

            if ($pembelian->status !== 'diajukan') {
                throw new \RuntimeException('Hanya transaksi dengan status diajukan yang dapat ditolak.');
            }

            $pembelian->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
                'rejected_at' => now(),
                'rejected_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $pembelian->load('items.asetKolektif');
        });
    }

    public function approveAndPostToAset(int $id, int $userId): TransaksiPembelian
    {
        return DB::transaction(function () use ($id, $userId) {
            $pembelian = TransaksiPembelian::with('items')->findOrFail($id);

            if ($pembelian->status === 'ditolak') {
                throw new \RuntimeException('Transaksi yang sudah ditolak tidak dapat disetujui.');
            }

            if ($pembelian->status === 'disetujui' && $pembelian->is_posted_to_aset) {
                return $pembelian->load('items.asetKolektif');
            }

            foreach ($pembelian->items as $item) {
                if ($item->aset_kolektif_id) {
                    continue;
                }

                $aset = DataAsetKolektif::create([
                    'nama_aset' => $item->nama_item,
                    'kategori_id' => $item->kategori_id,
                    'department_id' => $pembelian->department_id,
                    'deskripsi_aset' => $item->deskripsi,
                    'ukuran' => null,
                    'deskripsi_ukuran_bentuk' => null,
                    'lokasi_id' => $item->lokasi_id,
                    'kegunaan' => $item->kegunaan,
                    'keterangan_kegunaan' => 'Dibuat dari transaksi pembelian ' . $pembelian->nomor_pembelian,
                    'jumlah_barang' => $item->jumlah,
                    'tipe_grup' => $item->jumlah > 1 ? 'set' : 'individual',
                    'keterangan_tipe_grup' => null,
                    'nilai_budget' => $item->subtotal,
                    'keterangan_budget' => $pembelian->sumber_dana,
                    'pengelola_id' => $item->pengelola_id,
                    'tahun_pengadaan' => $item->tahun_pengadaan,
                    'nilai_pengadaan_total' => $item->subtotal,
                    'nilai_pengadaan_per_unit' => $item->harga_satuan,
                    'kondisi_id' => $item->kondisi_id,
                    'catatan' => $item->catatan,
                    'is_active' => true,
                ]);

                // Buat unit per barang (masing-masing punya QR code sendiri)
                app(DataAsetService::class)->syncUnits($aset);

                $item->update(['aset_kolektif_id' => $aset->id]);
            }

            $pembelian->update([
                'status' => 'disetujui',
                'is_posted_to_aset' => true,
                'approved_at' => now(),
                'approved_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $pembelian->load('items.asetKolektif');
        });
    }

    private function calculateTotal(array $items): float
    {
        return collect($items)->sum(function ($item) {
            return (float) $item['jumlah'] * (float) $item['harga_satuan'];
        });
    }

    private function generateNomorPembelian(string $tanggal): string
    {
        $date = date_create($tanggal);
        $prefix = 'PB-' . date_format($date, 'Ym');

        $maxSequence = (int) TransaksiPembelian::withTrashed()
            ->where('nomor_pembelian', 'like', $prefix . '-%')
            ->lockForUpdate()
            ->selectRaw('COALESCE(MAX(CAST(RIGHT(nomor_pembelian, 4) AS UNSIGNED)), 0) as max_sequence')
            ->value('max_sequence');

        return sprintf('%s-%04d', $prefix, $maxSequence + 1);
    }

    private function isDuplicateNomorPembelianException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = $e->getMessage();

        return $sqlState === '23000'
            && $driverCode === 1062
            && str_contains($message, 'nomor_pembelian');
    }
}
