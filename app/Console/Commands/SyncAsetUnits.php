<?php

namespace App\Console\Commands;

use App\Models\DataAsetKolektif;
use App\Services\DataAsetService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Menyamakan jumlah unit (data_aset_units) dengan jumlah barang setiap aset.
 * Berguna untuk aset yang dibuat sebelum fitur QR per unit tersedia.
 *
 * Contoh: php artisan aset:sync-units
 */
class SyncAsetUnits extends Command
{
    protected $signature = 'aset:sync-units {--aset= : Hanya sinkronkan aset dengan ID tertentu}';

    protected $description = 'Sinkronkan unit per barang (QR per unit) dengan jumlah barang setiap aset kolektif';

    public function handle(DataAsetService $service): int
    {
        $query = DataAsetKolektif::query()
            ->select(['id', 'kode_aset', 'jumlah_barang', 'kondisi_id'])
            ->orderBy('id');

        if ($this->option('aset')) {
            $query->whereKey((int) $this->option('aset'));
        }

        $synced = 0;
        $failed = 0;

        $query->chunkById(100, function ($asets) use ($service, &$synced, &$failed) {
            foreach ($asets as $aset) {
                try {
                    $service->syncUnits($aset);
                    $synced++;
                } catch (ValidationException $e) {
                    $failed++;
                    $this->warn("Aset #{$aset->id} ({$aset->kode_aset}): " . collect($e->errors())->flatten()->first());
                }
            }
        });

        $this->info("Selesai. {$synced} aset disinkronkan, {$failed} gagal.");

        return self::SUCCESS;
    }
}
