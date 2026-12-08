<?php

namespace App\Exports;

use App\Exports\Sheets\DataAsetReferenceSheet;
use App\Exports\Sheets\DataAsetTemplateSheet;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterKondisi;
use App\Models\MasterLokasi;
use App\Models\MasterPengelola;
use App\Models\User;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DataAsetTemplateExport implements Export, WithMultipleSheets
{
    public function __construct(private ?User $user = null)
    {
    }

    public function sheets(): array
    {
        $allowedDepartmentIds = $this->user?->getAllowedDepartmentIds();
        $divisionScopeLabel = $this->user?->getDivisionScopeLabel();

        $departmentQuery = Department::orderBy('name');
        if (is_array($allowedDepartmentIds)) {
            if (empty($allowedDepartmentIds)) {
                $departmentQuery->whereRaw('1 = 0');
            } else {
                $departmentQuery->whereIn('id', $allowedDepartmentIds);
            }
        }

        $references = [
            'kategori' => MasterKategori::where('is_active', true)->orderBy('nama_kategori')->pluck('nama_kategori')->values()->all(),
            'lokasi' => MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->pluck('nama_lokasi')->unique()->values()->all(),
            'pengelola' => MasterPengelola::where('is_active', true)->orderBy('nama_pengelola')->pluck('nama_pengelola')->values()->all(),
            'kondisi' => MasterKondisi::where('is_active', true)->orderBy('nama_kondisi')->pluck('nama_kondisi')->values()->all(),
            'departemen' => $departmentQuery->pluck('name')->values()->all(),
            'tipe_grup' => ['individual', 'set', 'grup'],
        ];

        return [
            new DataAsetTemplateSheet($references, $divisionScopeLabel),
            new DataAsetReferenceSheet($references, $divisionScopeLabel),
        ];
    }
}
