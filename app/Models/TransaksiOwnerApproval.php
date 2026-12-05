<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransaksiOwnerApproval extends Model
{
    use HasFactory;

    protected $table = 'transaksi_owner_approvals';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu Izin Pemilik',
        self::STATUS_APPROVED => 'Disetujui Pemilik',
        self::STATUS_REJECTED => 'Ditolak Pemilik',
    ];

    public const STATUS_COLORS = [
        self::STATUS_PENDING => 'bg-amber-100 text-amber-800',
        self::STATUS_APPROVED => 'bg-green-100 text-green-800',
        self::STATUS_REJECTED => 'bg-red-100 text-red-700',
    ];

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'data_aset_kolektif_id',
        'pemilik_user_id',
        'nama_pemilik',
        'kontak_pemilik',
        'status',
        'is_offline_confirmation',
        'approved_by',
        'approved_at',
        'catatan',
        'bukti_izin_path',
    ];

    protected $casts = [
        'is_offline_confirmation' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function approvable()
    {
        return $this->morphTo();
    }

    public function aset()
    {
        return $this->belongsTo(DataAsetKolektif::class, 'data_aset_kolektif_id');
    }

    public function pemilikUser()
    {
        return $this->belongsTo(User::class, 'pemilik_user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'bg-gray-100 text-gray-700';
    }

    public function getJenisTransaksiLabelAttribute(): string
    {
        return match ($this->approvable_type) {
            TransaksiPeminjaman::class => 'Peminjaman Aset',
            TransaksiMutasiAset::class => 'Mutasi Aset',
            TransaksiPemeliharaan::class => 'Pemeliharaan Aset',
            default => 'Transaksi Aset',
        };
    }

    public function getNomorTransaksiAttribute(): string
    {
        $parent = $this->relationLoaded('approvable') ? $this->approvable : null;
        if (!$parent) {
            return '#' . $this->approvable_id;
        }

        return $parent->nomor_peminjaman
            ?? $parent->nomor_mutasi
            ?? $parent->nomor_pemeliharaan
            ?? ('#' . $this->approvable_id);
    }

    public function getDetailUrlAttribute(): ?string
    {
        return match ($this->approvable_type) {
            TransaksiPeminjaman::class => route('transaksi.peminjaman.show', $this->approvable_id),
            TransaksiMutasiAset::class => route('transaksi.mutasi_aset.show', $this->approvable_id),
            TransaksiPemeliharaan::class => route('transaksi.pemeliharaan.show', $this->approvable_id),
            default => null,
        };
    }
}
