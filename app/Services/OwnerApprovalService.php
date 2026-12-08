<?php

namespace App\Services;

use App\Enums\PeminjamanStatus;
use App\Models\DataAsetKolektif;
use App\Models\TransaksiMutasiAset;
use App\Models\TransaksiOwnerApproval;
use App\Models\TransaksiPemeliharaan;
use App\Models\TransaksiPeminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class OwnerApprovalService
{
    /**
     * Buat / perbarui baris persetujuan pemilik (Tahap 1) untuk semua aset milik pribadi
     * yang terlibat di sebuah transaksi (Peminjaman, Mutasi, atau Pemeliharaan).
     *
     * @param  Model  $transaction
     * @param  array<int>  $asetIds
     */
    public function syncForTransaction(Model $transaction, array $asetIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $asetIds))));

        // Hapus persetujuan lama ketika transaksi dibuat ulang atau diedit
        TransaksiOwnerApproval::where('approvable_type', $transaction->getMorphClass())
            ->where('approvable_id', $transaction->getKey())
            ->delete();

        if (empty($ids)) {
            return;
        }

        $privateAssets = DataAsetKolektif::query()
            ->select(['id', 'status_kepemilikan', 'pemilik_user_id', 'nama_pemilik', 'kontak_pemilik'])
            ->with('pemilik:id,name')
            ->whereIn('id', $ids)
            ->where('status_kepemilikan', DataAsetKolektif::KEPEMILIKAN_PRIBADI)
            ->get();

        foreach ($privateAssets as $aset) {
            TransaksiOwnerApproval::create([
                'approvable_type' => $transaction->getMorphClass(),
                'approvable_id' => $transaction->getKey(),
                'data_aset_kolektif_id' => $aset->id,
                'pemilik_user_id' => $aset->pemilik_user_id,
                'nama_pemilik' => $aset->nama_pemilik ?: $aset->pemilik?->name ?: 'Pemilik Pribadi',
                'kontak_pemilik' => $aset->kontak_pemilik,
                'status' => TransaksiOwnerApproval::STATUS_PENDING,
                'is_offline_confirmation' => false,
            ]);
        }
    }

    /**
     * Pastikan seluruh izin pemilik (Tahap 1) sudah disetujui sebelum Admin
     * dapat menyetujui transaksi (Tahap 2).
     */
    public function ensureReadyForAdminApproval(Model $transaction): void
    {
        $approvals = TransaksiOwnerApproval::where('approvable_type', $transaction->getMorphClass())
            ->where('approvable_id', $transaction->getKey())
            ->get(['status', 'nama_pemilik']);

        if ($approvals->isEmpty()) {
            return;
        }

        if ($approvals->contains('status', TransaksiOwnerApproval::STATUS_REJECTED)) {
            throw new \RuntimeException('Transaksi ditolak oleh pemilik aset dan tidak dapat disetujui.');
        }

        $pendingOwners = $approvals
            ->where('status', TransaksiOwnerApproval::STATUS_PENDING)
            ->pluck('nama_pemilik')
            ->filter()
            ->unique()
            ->implode(', ');

        if ($approvals->contains('status', TransaksiOwnerApproval::STATUS_PENDING)) {
            $detail = $pendingOwners ? " ({$pendingOwners})" : '';
            throw new \RuntimeException("Menunggu izin pemilik aset pribadi terlebih dahulu{$detail} sebelum Admin dapat menyetujui.");
        }
    }

    /**
     * Cek apakah user boleh memproses (setujui/tolak) permintaan izin pemilik ini.
     *
     * @return array{allowed: bool, offline: bool}
     */
    public function canActorProcess(TransaksiOwnerApproval $approval, User $actor): array
    {
        // Pemilik akun menyetujui langsung aset miliknya
        if ($approval->pemilik_user_id && (int) $actor->id === (int) $approval->pemilik_user_id) {
            return ['allowed' => true, 'offline' => false];
        }

        // Pemilik tanpa akun (eksternal): Admin/approver transaksi mencatat konfirmasi offline (mis. via WA)
        if ($approval->pemilik_user_id === null && $this->canAdminApproveTransactionType($approval->approvable_type, $actor)) {
            return ['allowed' => true, 'offline' => true];
        }

        // Darurat: Super Admin / Admin Tim Aset dapat mencatat konfirmasi offline atas izin pemilik dengan catatan wajib
        if ($actor->canAccessAllDepartments()) {
            return ['allowed' => true, 'offline' => true];
        }

        return ['allowed' => false, 'offline' => false];
    }

    public function approve(
        TransaksiOwnerApproval $approval,
        User $actor,
        ?string $catatan = null,
        ?UploadedFile $bukti = null
    ): TransaksiOwnerApproval {
        return DB::transaction(function () use ($approval, $actor, $catatan, $bukti) {
            $locked = TransaksiOwnerApproval::whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if (!$locked->isPending()) {
                throw new \RuntimeException('Permintaan izin pemilik ini sudah diproses sebelumnya.');
            }

            $access = $this->canActorProcess($locked, $actor);
            if (!$access['allowed']) {
                throw new \RuntimeException('Anda tidak berhak menyetujui permintaan izin pemilik ini.');
            }

            $parent = $locked->approvable;
            if (!$parent || !$this->isParentPending($parent)) {
                throw new \RuntimeException('Transaksi induk sudah tidak dalam status menunggu persetujuan.');
            }

            $cleanNote = trim((string) $catatan);
            if ($access['offline'] && $cleanNote === '') {
                throw new \RuntimeException('Konfirmasi izin offline wajib menyertakan catatan (contoh: Pemilik menyetujui via WhatsApp).');
            }

            $buktiPath = null;
            if ($bukti) {
                $buktiPath = $bukti->store('owner-approvals', 'public');
            }

            $locked->update([
                'status' => TransaksiOwnerApproval::STATUS_APPROVED,
                'is_offline_confirmation' => $access['offline'],
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'catatan' => $cleanNote !== '' ? $cleanNote : null,
                'bukti_izin_path' => $buktiPath,
            ]);

            return $locked->fresh();
        });
    }

    public function reject(
        TransaksiOwnerApproval $approval,
        User $actor,
        string $alasan
    ): TransaksiOwnerApproval {
        return DB::transaction(function () use ($approval, $actor, $alasan) {
            $locked = TransaksiOwnerApproval::whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if (!$locked->isPending()) {
                throw new \RuntimeException('Permintaan izin pemilik ini sudah diproses sebelumnya.');
            }

            $access = $this->canActorProcess($locked, $actor);
            if (!$access['allowed']) {
                throw new \RuntimeException('Anda tidak berhak menolak permintaan izin pemilik ini.');
            }

            $parent = $locked->approvable;
            if (!$parent || !$this->isParentPending($parent)) {
                throw new \RuntimeException('Transaksi induk sudah tidak dalam status menunggu persetujuan.');
            }

            $cleanReason = trim($alasan);
            if ($cleanReason === '') {
                throw new \RuntimeException('Alasan penolakan wajib diisi.');
            }

            $locked->update([
                'status' => TransaksiOwnerApproval::STATUS_REJECTED,
                'is_offline_confirmation' => $access['offline'],
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'catatan' => $cleanReason,
            ]);

            // Otomatis ubah status transaksi induk menjadi ditolak
            $notePrefix = '[Ditolak Pemilik: ' . ($locked->nama_pemilik ?: 'Pemilik Aset') . '] ';
            if ($parent instanceof TransaksiPeminjaman) {
                $parent->update([
                    'status' => PeminjamanStatus::DITOLAK,
                    'approved_by' => $actor->id,
                    'catatan_approval' => $notePrefix . $cleanReason,
                    'updated_by' => $actor->id,
                ]);
            } elseif ($parent instanceof TransaksiMutasiAset) {
                $parent->update([
                    'status' => 'ditolak',
                    'approved_by' => $actor->id,
                    'catatan_approval' => $notePrefix . $cleanReason,
                    'updated_by' => $actor->id,
                ]);
            } elseif ($parent instanceof TransaksiPemeliharaan) {
                $parent->update([
                    'status' => 'ditolak',
                    'approved_by' => $actor->id,
                    'catatan_approval' => $notePrefix . $cleanReason,
                    'updated_by' => $actor->id,
                ]);
            }

            return $locked->fresh();
        });
    }

    /**
     * Hitung jumlah permintaan izin pemilik yang masih pending untuk user ini.
     */
    public function countPendingForUser(User $user): int
    {
        return TransaksiOwnerApproval::where('pemilik_user_id', $user->id)
            ->where('status', TransaksiOwnerApproval::STATUS_PENDING)
            ->count();
    }

    private function canAdminApproveTransactionType(string $approvableType, User $actor): bool
    {
        if ($actor->is_super_admin) {
            return true;
        }

        $permission = match ($approvableType) {
            TransaksiPeminjaman::class => 'transaksi.peminjaman.approve',
            TransaksiMutasiAset::class => 'transaksi.mutasi_aset.approve',
            TransaksiPemeliharaan::class => 'transaksi.pemeliharaan.approve',
            default => null,
        };

        return $permission !== null && $actor->hasPermission($permission);
    }

    private function isParentPending(Model $parent): bool
    {
        if ($parent instanceof TransaksiPeminjaman) {
            return in_array($parent->status, [PeminjamanStatus::DRAFT, PeminjamanStatus::DIAJUKAN], true);
        }

        return in_array($parent->status, ['draft', 'diajukan'], true);
    }
}
