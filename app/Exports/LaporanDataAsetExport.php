<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanDataAsetExport implements FromCollection, WithHeadings, WithMapping, WithEvents
{
    public function __construct(
        private Collection $laporanAset,
        private ?string $divisionScopeLabel = null
    ) {
    }

    public function collection(): Collection
    {
        return $this->laporanAset;
    }

    public function headings(): array
    {
        $columns = [
            'Kode Aset',
            'Nama Aset',
            'Kategori',
            'Lokasi',
            'Kondisi',
            'Pengelola',
            'Jumlah Barang',
            'Tahun Pengadaan',
            'Nilai Per Unit',
            'Nilai Total',
            'Status',
        ];

        if ($this->divisionScopeLabel) {
            return [
                ['LAPORAN DATA ASET — KHUSUS DIVISI: ' . $this->divisionScopeLabel],
                ['Keterangan: File ini hanya menampilkan data aset khusus untuk divisi ' . $this->divisionScopeLabel . ' (Dicetak: ' . now()->format('d/m/Y H:i') . ')'],
                [],
                $columns,
            ];
        }

        return $columns;
    }

    public function map($aset): array
    {
        return [
            $aset->kode_aset ?? '-',
            $aset->nama_aset ?? '-',
            $aset->kategori?->nama_kategori ?? '-',
            $aset->lokasi?->nama_lokasi ?? '-',
            $aset->kondisi?->nama_kondisi ?? '-',
            $aset->pengelola?->nama_pengelola ?? '-',
            $aset->jumlah_barang ?? 0,
            $aset->tahun_pengadaan ?? '-',
            $aset->nilai_pengadaan_per_unit ? number_format((float) $aset->nilai_pengadaan_per_unit, 0, ',', '.') : '-',
            $aset->nilai_pengadaan_total ? number_format((float) $aset->nilai_pengadaan_total, 0, ',', '.') : '-',
            $aset->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }

    public function registerEvents(): array
    {
        if (!$this->divisionScopeLabel) {
            return [];
        }

        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A2:K2');
                $sheet->getStyle('A1:K2')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '854D0E']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF9C3'],
                    ],
                ]);
                $sheet->getStyle('A4:K4')->getFont()->setBold(true);
            },
        ];
    }
}
