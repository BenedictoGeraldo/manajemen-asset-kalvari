<?php

namespace App\Exports;

use App\Exports\Sheets\DataAsetReferenceSheet;
use App\Exports\Sheets\DataAsetTemplateSheet;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterKondisi;
use App\Models\MasterLokasi;
use App\Models\MasterPengelola;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DataAsetTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        $references = [
            'kategori' => MasterKategori::where('is_active', true)->orderBy('nama_kategori')->pluck('nama_kategori')->values()->all(),
            'lokasi' => MasterLokasi::where('is_active', true)->orderBy('nama_lokasi')->pluck('nama_lokasi')->unique()->values()->all(),
            'pengelola' => MasterPengelola::where('is_active', true)->orderBy('nama_pengelola')->pluck('nama_pengelola')->values()->all(),
            'kondisi' => MasterKondisi::where('is_active', true)->orderBy('nama_kondisi')->pluck('nama_kondisi')->values()->all(),
            'departemen' => Department::orderBy('name')->pluck('name')->values()->all(),
            'tipe_grup' => ['individual', 'set', 'grup'],
        ];

        return [
            new DataAsetTemplateSheet($references),
            new DataAsetReferenceSheet($references),
        ];
    }
}
