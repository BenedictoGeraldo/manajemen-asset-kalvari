<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class DataAsetReferenceSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle, WithEvents
{
    public function __construct(
        private array $references,
        private ?string $divisionScopeLabel = null
    ) {
    }

    public function title(): string
    {
        return 'Referensi';
    }

    public function headings(): array
    {
        return [
            'Kategori (Wajib)',
            'Lokasi (Wajib)',
            'Pengelola (Wajib)',
            'Kondisi (Wajib)',
            'Departemen (Opsional)',
            'Tipe Grup',
        ];
    }

    public function array(): array
    {
        $cols = [
            $this->references['kategori'] ?? [],
            $this->references['lokasi'] ?? [],
            $this->references['pengelola'] ?? [],
            $this->references['kondisi'] ?? [],
            $this->references['departemen'] ?? [],
            $this->references['tipe_grup'] ?? [],
        ];

        $maxRows = max(array_map('count', $cols) ?: [0]);
        $rows = [];

        for ($i = 0; $i < $maxRows; $i++) {
            $rows[] = [
                $cols[0][$i] ?? '',
                $cols[1][$i] ?? '',
                $cols[2][$i] ?? '',
                $cols[3][$i] ?? '',
                $cols[4][$i] ?? '',
                $cols[5][$i] ?? '',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E40AF'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Kotak Petunjuk Pengisian di kolom H:I
                $notes = [
                    ['PETUNJUK PENGISIAN TEMPLATE IMPORT ASET', ''],
                ];

                if ($this->divisionScopeLabel) {
                    $notes[] = [
                        'Cakupan Divisi',
                        "KHUSUS DIVISI {$this->divisionScopeLabel}: Template ini hanya berlaku untuk mengimpor aset milik divisi Anda. Daftar Departemen di kolom E telah dibatasi sesuai divisi Anda.",
                    ];
                }

                $notes = array_merge($notes, [
                    ['Warna Kuning', 'Kolom dengan background KUNING di sheet "Template Data Aset" WAJIB diisi (nama_aset, kategori, lokasi, pengelola, kondisi).'],
                    ['Dropdown Referensi', 'Kolom kategori, lokasi, pengelola, kondisi, departemen, dan tipe_grup sudah dilengkapi dropdown dari sheet ini.'],
                    ['Jangan Ubah Header', 'Jangan mengubah atau menghapus nama kolom pada Baris 1 di sheet "Template Data Aset". Mulai isi data dari Baris 2.'],
                    ['QR Code per Unit', 'Setiap baris aset yang diupload otomatis dibuatkan QR Code per unit 1-per-1 sesuai angka pada kolom jumlah_barang (mis. 100 -> -001 s/d -100).'],
                    ['Sheet yang Dibaca', 'Saat upload, sistem hanya membaca sheet pertama ("Template Data Aset"). Sheet "Referensi" tidak ikut diimport.'],
                ]);

                $lastNoteRow = count($notes);
                $sheet->fromArray($notes, null, 'H1');
                $sheet->mergeCells('H1:I1');
                $sheet->getStyle('H1:I1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '854D0E']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF08A'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle("H2:H{$lastNoteRow}")->getFont()->setBold(true);
                $sheet->getStyle("H1:I{$lastNoteRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1D5DB'],
                        ],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                ]);
                $sheet->getColumnDimension('G')->setWidth(3);
                $sheet->getColumnDimension('H')->setWidth(22);
                $sheet->getColumnDimension('I')->setWidth(65);
                $sheet->freezePane('A2');
            },
        ];
    }
}
