<?php

namespace App\Services;

use App\Models\DataAsetKolektif;
use App\Models\TransaksiPeminjaman;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PeminjamanService
{
    public function getPaginatedPeminjaman(array $filters = []): LengthAwarePaginator
    {
        $this->syncOverdueStatuses();
        $search = $filters['search'] ?? null;
        $status = $filters['status'] ?? null;
        $creatorId = $filters['creator_id'] ?? null;
        $departmentId = $filters['department_id'] ?? null;
        $perPage = $filters['per_page'] ?? 10;

        $query = TransaksiPeminjaman::withCount('items')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('created_at')
            ->search($search);

        if ($status) {
            $query->where('status', $status);
        }

        if ($creatorId) {
            $query->where('created_by', $creatorId);
        }

        if ($departmentId) {
            $query->whereHas('creator', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        return $query->paginate($perPage);
    }

    public function getById(int $id): TransaksiPeminjaman
    {
        // Sync status terlambat — di-cache 1 hari agar tidak UPDATE tiap request
        $this->syncOverdueStatuses();
        return TransaksiPeminjaman::with([
            'items.aset.kategori',
            'items.aset.lokasi',
            'items.kondisiAwal',
            'items.kondisiAkhir',
            'approver',
            'handoverBy',
            'returnedBy',
            'ownerApprovals.aset:id,kode_aset,nama_aset,status_kepemilikan,nama_pemilik,kontak_pemilik',
            'ownerApprovals.pemilikUser:id,name',
            'ownerApprovals.approver:id,name',
        ])->findOrFail($id);
    }

    public function create(array $data, ?int $userId = null): TransaksiPeminjaman
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $userId) {
            $items = $this->normalizeItems($data['items'] ?? []);
                    unset($data['items']);

                    $peminjaman = TransaksiPeminjaman::create([
                        ...$data,
                        'status' => \App\Enums\PeminjamanStatus::DIAJUKAN,
                        'nomor_peminjaman' => $this->generateNomorPeminjaman($data['tanggal_pengajuan']),
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    $reservedMap = $this->getReservedStock();

                    foreach ($items as $item) {
                        $aset = DataAsetKolektif::findOrFail($item['data_aset_kolektif_id']);

                        $reserved = $reservedMap[$item['data_aset_kolektif_id']] ?? 0;
                        $available = (int) $aset->jumlah_barang - $reserved;

                        if ((int) $item['jumlah'] > $available) {
                            throw new \RuntimeException(
                                'Stok aset "' . $aset->nama_aset . '" tidak mencukupi.'
                                . ' Tersedia: ' . $available
                                . ' (stok: ' . $aset->jumlah_barang . ', sedang dipesan: ' . $reserved . ')'
                                . ', diminta: ' . $item['jumlah'] . '.'
                            );
                        }

                        $peminjaman->items()->create([
                            ...$item,
                            'aset_kode_snapshot' => $aset->kode_aset,
                            'aset_nama_snapshot' => $aset->nama_aset,
                        ]);
                    }

                    app(OwnerApprovalService::class)->syncForTransaction(
                        $peminjaman,
                        collect($items)->pluck('data_aset_kolektif_id')->all()
                    );

                    return $peminjaman->load('items', 'ownerApprovals');
                });
            } catch (QueryException $e) {
                if (!$this->isDuplicateNomorPeminjamanException($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat transaksi peminjaman karena bentrok nomor peminjaman.');
    }

    public function update(int $id, array $data, ?int $userId = null): TransaksiPeminjaman
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $peminjaman = TransaksiPeminjaman::with('items')->findOrFail($id);

            if (!$peminjaman->canEdit()) {
                throw new \RuntimeException('Transaksi pada status saat ini tidak dapat diubah.');
            }

            $items = $this->normalizeItems($data['items']);
            unset($data['items']);

            $peminjaman->update([
                ...$data,
                'updated_by' => $userId,
            ]);

            $peminjaman->items()->delete();
            foreach ($items as $item) {
                $aset = DataAsetKolektif::findOrFail($item['data_aset_kolektif_id']);

                $peminjaman->items()->create([
                    ...$item,
                    'aset_kode_snapshot' => $aset->kode_aset,
                    'aset_nama_snapshot' => $aset->nama_aset,
                ]);
            }

            app(OwnerApprovalService::class)->syncForTransaction(
                $peminjaman,
                collect($items)->pluck('data_aset_kolektif_id')->all()
            );

            return $peminjaman->load('items', 'ownerApprovals');
        });
    }

    public function delete(int $id, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($id, $userId) {
            $peminjaman = TransaksiPeminjaman::findOrFail($id);

            if (!$peminjaman->canDelete()) {
                throw new \RuntimeException('Transaksi pada status saat ini tidak dapat dihapus.');
            }

            $peminjaman->update(['deleted_by' => $userId]);

            return (bool) $peminjaman->delete();
        });
    }

    public function approve(int $id, int $userId, ?string $catatan = null): TransaksiPeminjaman
    {
        return DB::transaction(function () use ($id, $userId, $catatan) {
            $peminjaman = TransaksiPeminjaman::findOrFail($id);

            if (!in_array($peminjaman->status, [\App\Enums\PeminjamanStatus::DRAFT, \App\Enums\PeminjamanStatus::DIAJUKAN], true)) {
                throw new \RuntimeException('Status transaksi tidak dapat disetujui.');
            }

            // Tahap 1 harus selesai dulu jika ada aset milik pribadi
            app(OwnerApprovalService::class)->ensureReadyForAdminApproval($peminjaman);

            $peminjaman->update([
                'status' => \App\Enums\PeminjamanStatus::DISETUJUI,
                'tanggal_disetujui' => now(),
                'approved_by' => $userId,
                'catatan_approval' => $catatan,
                'updated_by' => $userId,
            ]);

            return $peminjaman;
        });
    }

    public function reject(int $id, int $userId, ?string $catatan = null): TransaksiPeminjaman
    {
        return DB::transaction(function () use ($id, $userId, $catatan) {
            $peminjaman = TransaksiPeminjaman::findOrFail($id);

            if (!in_array($peminjaman->status, [\App\Enums\PeminjamanStatus::DRAFT, \App\Enums\PeminjamanStatus::DIAJUKAN], true)) {
                throw new \RuntimeException('Status transaksi tidak dapat ditolak.');
            }

            $peminjaman->update([
                'status' => \App\Enums\PeminjamanStatus::DITOLAK,
                'catatan_approval' => $catatan,
                'updated_by' => $userId,
            ]);

            return $peminjaman;
        });
    }

    public function handover(int $id, array $data, int $userId): TransaksiPeminjaman
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $peminjaman = TransaksiPeminjaman::with('items.aset')->findOrFail($id);

            if ($peminjaman->status !== \App\Enums\PeminjamanStatus::DISETUJUI) {
                throw new \RuntimeException('Serah terima hanya dapat dilakukan pada transaksi disetujui.');
            }

            $itemsPayload = collect($data['items'] ?? [])->keyBy(fn ($item) => (int) $item['id']);

            foreach ($peminjaman->items as $item) {
                $payload = $itemsPayload->get($item->id, []);

                $aset = DataAsetKolektif::where('id', $item->data_aset_kolektif_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($aset->jumlah_barang < $item->jumlah) {
                    throw new \RuntimeException('Stok aset "' . $aset->nama_aset . '" tidak mencukupi untuk dipinjam.');
                }

                $aset->decrement('jumlah_barang', $item->jumlah);

                $item->update([
                    'kondisi_awal_id' => $payload['kondisi_awal_id'] ?? null,
                    'catatan_serah_terima' => $payload['catatan_serah_terima'] ?? null,
                ]);
            }

            $peminjaman->update([
                'status' => \App\Enums\PeminjamanStatus::DIPINJAM,
                'tanggal_serah_terima' => $data['tanggal_serah_terima'] ?? now(),
                'handover_by' => $userId,
                'catatan_serah_terima' => $data['catatan_serah_terima'] ?? null,
                'updated_by' => $userId,
            ]);

            return $peminjaman->load('items.aset');
        });
    }

    public function returnAssets(int $id, array $data, int $userId): TransaksiPeminjaman
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $peminjaman = TransaksiPeminjaman::with('items.aset')->findOrFail($id);

            if (!in_array($peminjaman->status, [\App\Enums\PeminjamanStatus::DIPINJAM, \App\Enums\PeminjamanStatus::TERLAMBAT], true)) {
                throw new \RuntimeException('Pengembalian hanya dapat dilakukan pada transaksi dipinjam/terlambat.');
            }

            $itemsPayload = collect($data['items'] ?? [])->keyBy(fn ($item) => (int) $item['id']);

            foreach ($peminjaman->items as $item) {
                $payload = $itemsPayload->get($item->id, []);

                $aset = DataAsetKolektif::where('id', $item->data_aset_kolektif_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $aset->increment('jumlah_barang', $item->jumlah);

                $item->update([
                    'kondisi_akhir_id' => $payload['kondisi_akhir_id'] ?? null,
                    'catatan_pengembalian' => $payload['catatan_pengembalian'] ?? null,
                    'returned_at' => $data['tanggal_dikembalikan'] ?? now(),
                ]);
            }

            $peminjaman->update([
                'status' => \App\Enums\PeminjamanStatus::DIKEMBALIKAN,
                'tanggal_dikembalikan' => $data['tanggal_dikembalikan'] ?? now(),
                'returned_by' => $userId,
                'catatan_pengembalian' => $data['catatan_pengembalian'] ?? null,
                'updated_by' => $userId,
            ]);

            return $peminjaman->load('items.aset');
        });
    }

    /**
     * Get reserved stock per aset dari peminjaman dengan status pending (DRAFT, DIAJUKAN, DISETUJUI).
     * Return map [aset_id => total_reserved_quantity].
     *
     * @param int|null $excludePeminjamanId  Peminjaman ID yang dikecualikan (untuk edit).
     * @return array<int, int>
     */
    public function getReservedStock(?int $excludePeminjamanId = null): array
    {
        $query = \App\Models\TransaksiPeminjamanItem::query()
            ->join('transaksi_peminjaman', 'transaksi_peminjaman_items.transaksi_peminjaman_id', '=', 'transaksi_peminjaman.id')
            ->whereIn('transaksi_peminjaman.status', [
                \App\Enums\PeminjamanStatus::DRAFT->value,
                \App\Enums\PeminjamanStatus::DIAJUKAN->value,
                \App\Enums\PeminjamanStatus::DISETUJUI->value,
            ]);

        if ($excludePeminjamanId) {
            $query->where('transaksi_peminjaman.id', '!=', $excludePeminjamanId);
        }

        return $query
            ->groupBy('transaksi_peminjaman_items.data_aset_kolektif_id')
            ->select('transaksi_peminjaman_items.data_aset_kolektif_id')
            ->selectRaw('SUM(transaksi_peminjaman_items.jumlah) as reserved')
            ->pluck('reserved', 'data_aset_kolektif_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }

    private function normalizeItems(array $items): array
    {
        $normalized = collect($items)
            ->filter(fn ($item) => !empty($item['data_aset_kolektif_id']) && (int) ($item['jumlah'] ?? 0) > 0)
            ->groupBy(fn ($item) => (int) $item['data_aset_kolektif_id'])
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'data_aset_kolektif_id' => (int) $first['data_aset_kolektif_id'],
                    'jumlah' => (int) $group->sum(fn ($row) => (int) $row['jumlah']),
                    'catatan_item' => $first['catatan_item'] ?? null,
                ];
            })
            ->values()
            ->all();

        if (empty($normalized)) {
            throw new \RuntimeException('Minimal satu item aset harus diisi.');
        }

        return $normalized;
    }

    /**
     * Sinkronisasi status peminjaman yang terlambat ke DB.
     *
     * Menggunakan cache harian agar query UPDATE hanya berjalan SEKALI per hari,
     * bukan setiap request. Admin tetap melihat status terlambat yang akurat
     * karena sync dijalankan pada request pertama setiap harinya.
     *
     * Juga bisa dijalankan manual via: php artisan peminjaman:sync-overdue
     */
    public function syncOverdueStatuses(): void
    {
        $cacheKey = 'peminjaman_overdue_synced_' . today()->format('Y-m-d');

        Cache::remember($cacheKey, now()->endOfDay(), function () {
            TransaksiPeminjaman::query()
                ->where('status', \App\Enums\PeminjamanStatus::DIPINJAM)
                ->whereNotNull('tanggal_rencana_kembali')
                ->whereDate('tanggal_rencana_kembali', '<', now()->toDateString())
                ->update(['status' => \App\Enums\PeminjamanStatus::TERLAMBAT]);

            return true;
        });
    }

    private function generateNomorPeminjaman(string $tanggal): string
    {
        $date = date_create($tanggal);
        $prefix = 'PMJ-' . date_format($date, 'Ym');

        $sequenceExpr = DB::getDriverName() === 'sqlite'
            ? 'COALESCE(MAX(CAST(SUBSTR(nomor_peminjaman, -4) AS INTEGER)), 0) as max_sequence'
            : 'COALESCE(MAX(CAST(RIGHT(nomor_peminjaman, 4) AS UNSIGNED)), 0) as max_sequence';

        $maxSequence = (int) TransaksiPeminjaman::withTrashed()
            ->where('nomor_peminjaman', 'like', $prefix . '-%')
            ->lockForUpdate()
            ->selectRaw($sequenceExpr)
            ->value('max_sequence');

        return sprintf('%s-%04d', $prefix, $maxSequence + 1);
    }

    private function isDuplicateNomorPeminjamanException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000'
            && $driverCode === 1062
            && str_contains($e->getMessage(), 'nomor_peminjaman');
    }
}
