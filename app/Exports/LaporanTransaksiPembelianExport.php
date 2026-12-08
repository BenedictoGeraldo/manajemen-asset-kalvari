<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanTransaksiPembelianExport implements FromCollection, WithHeadings, WithMapping, WithEvents
{
    public function __construct(
        private Collection $laporanPembelian,
        private ?string $divisionScopeLabel = null
    ) {
    }

    public function collection(): Collection
    {
        return $this->laporanPembelian;
    }

    public function headings(): array
    {
        $columns = [
            'Nomor Pembelian',
            'Tanggal Pembelian',
            'Vendor',
            'Kontak Vendor',
            'Sumber Dana',
            'Jumlah Item',
            'Total Nilai',
            'Status',
            'Sudah Diposting Ke Aset',
            'Tanggal Dibuat',
        ];

        if ($this->divisionScopeLabel) {
            return [
                ['LAPORAN TRANSAKSI PEMBELIAN — KHUSUS DIVISI: ' . $this->divisionScopeLabel],
                ['Keterangan: File ini hanya menampilkan data pembelian khusus untuk divisi ' . $this->divisionScopeLabel . ' (Dicetak: ' . now()->format('d/m/Y H:i') . ')'],
                [],
                $columns,
            ];
        }

        return $columns;
    }

    public function map($pembelian): array
    {
        return [
            $pembelian->nomor_pembelian,
            optional($pembelian->tanggal_pembelian)->format('d/m/Y'),
            $pembelian->vendor_nama,
            $pembelian->vendor_kontak ?? '-',
            $pembelian->sumber_dana ?? '-',
            $pembelian->items_count ?? 0,
            'Rp ' . number_format((float) $pembelian->total_nilai, 0, ',', '.'),
            ucfirst($pembelian->status),
            $pembelian->is_posted_to_aset ? 'Ya' : 'Belum',
            optional($pembelian->created_at)->format('d/m/Y H:i'),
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
