<?php

namespace App\Exports;

use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanPemusnahanExport implements FromCollection, WithHeadings, WithMapping, WithEvents
{
    protected $pemusnahans;
    protected ?string $divisionScopeLabel;

    public function __construct($pemusnahans, ?string $divisionScopeLabel = null)
    {
        $this->pemusnahans = $pemusnahans;
        $this->divisionScopeLabel = $divisionScopeLabel;
    }

    public function collection(): Enumerable
    {
        return $this->pemusnahans;
    }

    public function headings(): array
    {
        $columns = [
            'ID',
            'Kode Transaksi',
            'Nama Aset',
            'Kode Aset',
            'Jumlah Dimusnahkan',
            'Tanggal Pemusnahan',
            'Alasan',
            'Metode',
            'Penanggung Jawab',
            'Catatan',
        ];

        if ($this->divisionScopeLabel) {
            return [
                ['LAPORAN PEMUSNAHAN ASET — KHUSUS DIVISI: ' . $this->divisionScopeLabel],
                ['Keterangan: File ini hanya menampilkan data pemusnahan aset khusus untuk divisi ' . $this->divisionScopeLabel . ' (Dicetak: ' . now()->format('d/m/Y H:i') . ')'],
                [],
                $columns,
            ];
        }

        return $columns;
    }

    public function map($pemusnahan): array
    {
        return [
            $pemusnahan->id,
            $pemusnahan->kode_transaksi,
            $pemusnahan->aset?->nama_aset ?? '-',
            $pemusnahan->aset?->kode_aset ?? '-',
            $pemusnahan->jumlah_dimusnahkan,
            optional($pemusnahan->tanggal_pemusnahan)->format('d/m/Y') ?? '-',
            $pemusnahan->alasan_pemusnahan,
            $pemusnahan->metode_pemusnahan,
            $pemusnahan->penanggung_jawab,
            $pemusnahan->catatan,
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
                $sheet->mergeCells('A1:J1');
                $sheet->mergeCells('A2:J2');
                $sheet->getStyle('A1:J2')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '854D0E']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF9C3'],
                    ],
                ]);
                $sheet->getStyle('A4:J4')->getFont()->setBold(true);
            },
        ];
    }
}
