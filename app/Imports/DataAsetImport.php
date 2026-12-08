<?php

namespace App\Imports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Hanya membaca sheet pertama (Template Data Aset) sehingga sheet "Referensi"
 * pada file template Excel tidak ikut diimport.
 */
class DataAsetImport implements Import, WithMultipleSheets
{
    protected DataAsetSheetImport $sheetImport;

    public function __construct(?User $user = null)
    {
        $this->sheetImport = new DataAsetSheetImport($user);
    }

    public function sheets(): array
    {
        return [
            0 => $this->sheetImport,
        ];
    }

    public function getImportedCount(): int
    {
        return $this->sheetImport->getImportedCount();
    }

    public function getSkippedCount(): int
    {
        return $this->sheetImport->getSkippedCount();
    }

    public function getErrors(): array
    {
        return $this->sheetImport->getErrors();
    }
}
