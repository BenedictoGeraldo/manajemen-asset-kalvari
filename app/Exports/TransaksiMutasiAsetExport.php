<?php

namespace App\Exports;

use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class TransaksiMutasiAsetExport implements FromCollection, WithHeadings, WithMapping, WithEvents
{
    public function __construct(
        private $mutasis,
        private ?string $divisionScopeLabel = null
    ) {
    }

    public function collection(): Enumerable
    {
        return $this->mutasis;
    }

    public function headings(): array
    {
        $columns = [
            'Nomor Mutasi',
            'Tanggal Mutasi',
            'Kode Aset',
            'Nama Aset',
            'Status',
            'Nama Pengaju',
            'Unit Pengaju',
            'Lokasi Lama',
            'Lokasi Baru',
            'Tanggal Diajukan',
            'Tanggal Disetujui',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Dibuat Pada',
        ];

        if ($this->divisionScopeLabel) {
            return [
                ['LAPORAN MUTASI ASET — KHUSUS DIVISI: ' . $this->divisionScopeLabel],
                ['Keterangan: File ini hanya menampilkan data mutasi aset khusus untuk divisi ' . $this->divisionScopeLabel . ' (Dicetak: ' . now()->format('d/m/Y H:i') . ')'],
                [],
                $columns,
            ];
        }

        return $columns;
    }

    public function map($mutasi): array
    {
        return [
            $mutasi->nomor_mutasi,
            $mutasi->tanggal_mutasi?->format('d/m/Y') ?? '-',
            $mutasi->aset?->kode_aset,
            $mutasi->aset?->nama_aset,
            ucfirst($mutasi->status),
            $mutasi->nama_pengaju ?? '-',
            $mutasi->unit_pengaju ?? '-',
            $mutasi->lokasiLama?->nama_lokasi ?? '-',
            $mutasi->lokasiBaru?->nama_lokasi ?? '-',
            $mutasi->tanggal_diajukan?->format('d/m/Y H:i') ?? '-',
            $mutasi->tanggal_disetujui?->format('d/m/Y H:i') ?? '-',
            $mutasi->tanggal_mulai?->format('d/m/Y H:i') ?? '-',
            $mutasi->tanggal_selesai?->format('d/m/Y H:i') ?? '-',
            $mutasi->created_at?->format('d/m/Y H:i') ?? '-',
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
                $sheet->mergeCells('A1:N1');
                $sheet->mergeCells('A2:N2');
                $sheet->getStyle('A1:N2')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '854D0E']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF9C3'],
                    ],
                ]);
                $sheet->getStyle('A4:N4')->getFont()->setBold(true);
            },
        ];
    }
}
