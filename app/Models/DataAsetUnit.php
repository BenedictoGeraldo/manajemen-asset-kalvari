<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu unit fisik dari sebuah aset kolektif.
 * Contoh: aset "Kursi Lipat" berjumlah 100 memiliki 100 unit,
 * masing-masing dengan kode_unit & QR code sendiri.
 */
class DataAsetUnit extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    protected $table = 'data_aset_units';

    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_DALAM_PERBAIKAN = 'dalam_perbaikan';
    public const STATUS_DIMUSNAHKAN = 'dimusnahkan';
    public const STATUS_HILANG = 'hilang';

    /**
     * Label tampilan untuk setiap status.
     */
    public const STATUS_LABELS = [
        self::STATUS_TERSEDIA => 'Tersedia',
        self::STATUS_DIPINJAM => 'Dipinjam',
        self::STATUS_DALAM_PERBAIKAN => 'Dalam Perbaikan',
        self::STATUS_DIMUSNAHKAN => 'Dimusnahkan',
        self::STATUS_HILANG => 'Hilang',
    ];

    /**
     * Kelas warna Tailwind untuk badge status.
     */
    public const STATUS_COLORS = [
        self::STATUS_TERSEDIA => 'bg-green-100 text-green-800',
        self::STATUS_DIPINJAM => 'bg-indigo-100 text-indigo-800',
        self::STATUS_DALAM_PERBAIKAN => 'bg-yellow-100 text-yellow-800',
        self::STATUS_DIMUSNAHKAN => 'bg-gray-200 text-gray-700',
        self::STATUS_HILANG => 'bg-red-100 text-red-700',
    ];

    /**
     * Urutan prioritas unit yang boleh dihapus otomatis saat jumlah barang dikurangi.
     * Unit "dipinjam" dan "dalam_perbaikan" tidak pernah dihapus otomatis.
     */
    public const REMOVABLE_STATUSES = [
        self::STATUS_DIMUSNAHKAN,
        self::STATUS_HILANG,
        self::STATUS_TERSEDIA,
    ];

    protected $fillable = [
        'data_aset_kolektif_id',
        'kode_unit',
        'nomor_urut',
        'kondisi_id',
        'status',
        'gambar_unit_base64',
        'catatan_khusus',
    ];

    protected $casts = [
        'nomor_urut' => 'integer',
    ];

    // Relationships
    public function aset()
    {
        return $this->belongsTo(DataAsetKolektif::class, 'data_aset_kolektif_id');
    }

    public function kondisi()
    {
        return $this->belongsTo(MasterKondisi::class, 'kondisi_id');
    }

    // Accessors

    /**
     * Foto unit: pakai foto khusus unit jika ada, jika tidak pakai foto aset induk.
     * Pastikan relasi `aset` sudah di-load (eager load) agar tidak terjadi lazy loading.
     */
    public function getGambarAttribute(): ?string
    {
        if (!empty($this->gambar_unit_base64)) {
            return $this->gambar_unit_base64;
        }

        return $this->aset?->gambar_aset_base64;
    }

    public function getHasCustomGambarAttribute(): bool
    {
        return !empty($this->gambar_unit_base64);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'bg-gray-100 text-gray-700';
    }
}
