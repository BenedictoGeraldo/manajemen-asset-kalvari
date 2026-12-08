<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class DataAsetTemplateSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle, WithEvents
{
    public const HEADERS = [
        'nama_aset',
        'kategori',
        'deskripsi_aset',
        'ukuran',
        'deskripsi_ukuran_bentuk',
        'lokasi',
        'kegunaan',
        'keterangan_kegunaan',
        'jumlah_barang',
        'tipe_grup',
        'keterangan_tipe_grup',
        'nilai_budget',
        'sumber_dana',
        'keterangan_budget',
        'pengelola',
        'tahun_pengadaan',
        'nilai_pengadaan_total',
        'nilai_pengadaan_per_unit',
        'kondisi',
        'catatan',
        'departemen',
    ];

    /**
     * Kolom mandatory (diberi background kuning & komentar WAJIB DIISI).
     */
    public const MANDATORY_COLUMNS = [
        'A' => 'nama_aset',
        'B' => 'kategori',
        'F' => 'lokasi',
        'O' => 'pengelola',
        'S' => 'kondisi',
    ];

    public function __construct(
        private array $references,
        private ?string $divisionScopeLabel = null
    ) {
    }

    public function title(): string
    {
        return 'Template Data Aset';
    }

    public function headings(): array
    {
        return self::HEADERS;
    }

    public function array(): array
    {
        // Baris data kosong agar tidak terjadi duplikasi header di Baris 2
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Style default seluruh header (A1:U1)
                $sheet->getStyle('A1:U1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => '1F2937'],
                        'size' => 11,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E5E7EB'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '9CA3AF'],
                        ],
                    ],
                ]);

                // Background kuning untuk kolom mandatory + cell comment
                foreach (self::MANDATORY_COLUMNS as $col => $fieldName) {
                    $cell = "{$col}1";
                    $sheet->getStyle($cell)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('FEF08A');

                    $sheet->getComment($cell)
                        ->getText()
                        ->createTextRun("WAJIB DIISI ({$fieldName}). Jangan biarkan kosong.");
                }

                // Catatan singkat di Row 1 (di luar kolom tabel, tidak mengganggu baris data 2..N)
                $notePrefix = $this->divisionScopeLabel
                    ? "KHUSUS DIVISI {$this->divisionScopeLabel}: Template ini hanya untuk mengimpor aset milik divisi Anda. "
                    : '';

                $sheet->setCellValue(
                    'W1',
                    $notePrefix . 'CATATAN: Kolom header KUNING WAJIB diisi. Pilih kategori/lokasi/pengelola/kondisi/departemen/tipe_grup dari dropdown (lihat sheet "Referensi"). Isi data mulai Baris 2; QR per unit dibuat otomatis sesuai jumlah_barang.'
                );
                $sheet->getStyle('W1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => '854D0E'],
                        'size' => 10,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF9C3'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'EAB308'],
                        ],
                    ],
                ]);
                $sheet->getColumnDimension('V')->setWidth(3);
                $sheet->getColumnDimension('W')->setWidth(65);
                $sheet->getRowDimension(1)->setRowHeight(36);

                // Freeze header row
                $sheet->freezePane('A2');

                // Terapkan Excel Data Validation dropdown pada baris 2..500 yang mereferensi sheet "Referensi"
                $dropdownMap = [
                    'B' => ['refCol' => 'A', 'count' => count($this->references['kategori'] ?? []), 'title' => 'Kategori (Wajib)', 'strict' => true],
                    'F' => ['refCol' => 'B', 'count' => count($this->references['lokasi'] ?? []), 'title' => 'Lokasi (Wajib)', 'strict' => true],
                    'O' => ['refCol' => 'C', 'count' => count($this->references['pengelola'] ?? []), 'title' => 'Pengelola (Wajib)', 'strict' => true],
                    'S' => ['refCol' => 'D', 'count' => count($this->references['kondisi'] ?? []), 'title' => 'Kondisi (Wajib)', 'strict' => true],
                    'U' => ['refCol' => 'E', 'count' => count($this->references['departemen'] ?? []), 'title' => 'Departemen (Opsional)', 'strict' => false],
                    'J' => ['refCol' => 'F', 'count' => count($this->references['tipe_grup'] ?? []), 'title' => 'Tipe Grup', 'strict' => true],
                ];

                $maxInputRow = 500;
                foreach ($dropdownMap as $col => $cfg) {
                    if ($cfg['count'] <= 0) {
                        continue;
                    }

                    $endRefRow = $cfg['count'] + 1;
                    $formula = sprintf("='Referensi'!\$%s\$2:\$%s\$%d", $cfg['refCol'], $cfg['refCol'], $endRefRow);

                    $validation = new DataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle($cfg['strict'] ? DataValidation::STYLE_STOP : DataValidation::STYLE_WARNING);
                    $validation->setAllowBlank(!$cfg['strict']);
                    $validation->setShowInputMessage(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setShowDropDown(true);
                    $validation->setPromptTitle($cfg['title']);
                    $validation->setPrompt('Pilih nilai dari dropdown sesuai sheet Referensi.');
                    $validation->setErrorTitle('Nilai Tidak Valid');
                    $validation->setError('Silakan pilih nilai yang tersedia di dropdown (lihat sheet Referensi).');
                    $validation->setFormula1($formula);

                    $sheet->setDataValidation("{$col}2:{$col}{$maxInputRow}", $validation);
                }
            },
        ];
    }
}
