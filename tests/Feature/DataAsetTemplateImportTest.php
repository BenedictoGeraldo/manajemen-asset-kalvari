<?php

namespace Tests\Feature;

use App\Exports\DataAsetTemplateExport;
use App\Imports\DataAsetImport;
use App\Models\DataAsetKolektif;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterKondisi;
use App\Models\MasterLokasi;
use App\Models\MasterPengelola;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DataAsetTemplateImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Department::create(['code' => 'K-PMD', 'name' => 'Pemuda', 'type' => 'Komisi']);
        MasterKategori::create(['nama_kategori' => 'Furnitur', 'is_active' => true]);
        MasterLokasi::create(['nama_lokasi' => 'Aula Utama', 'kode_lokasi' => 'AU', 'is_active' => true]);
        MasterKondisi::create(['nama_kondisi' => 'Baik', 'is_active' => true]);
        MasterPengelola::create(['nama_pengelola' => 'Seksi Sarpras', 'kode_pengelola' => 'SPR001', 'is_active' => true]);

        $role = Role::create(['name' => 'Super Admin', 'slug' => 'superadmin']);
        $this->user = User::create([
            'name' => 'Admin Test',
            'username' => 'admin.excel',
            'email' => 'excel@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->actingAs($this->user);
    }

    public function test_template_has_no_duplicate_headers_has_yellow_mandatory_and_reference_dropdowns_and_imports_units(): void
    {
        $binary = Excel::raw(new DataAsetTemplateExport(), \Maatwebsite\Excel\Excel::XLSX);
        $tmpPath = storage_path('framework/testing/template-test-' . uniqid() . '.xlsx');
        if (!is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }
        file_put_contents($tmpPath, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpPath);

            // Harus punya 2 sheet: Template Data Aset & Referensi
            $this->assertSame(['Template Data Aset', 'Referensi'], $spreadsheet->getSheetNames());

            $sheet = $spreadsheet->getSheet(0);

            // Baris 1 adalah header, Baris 2 HARUS kosong (tidak ada duplikat header)
            $this->assertSame('nama_aset', $sheet->getCell('A1')->getValue());
            $this->assertNull($sheet->getCell('A2')->getValue());

            // Kolom mandatory memiliki background kuning FEF08A & comment WAJIB DIISI
            foreach (['A1', 'B1', 'F1', 'O1', 'S1'] as $cell) {
                $this->assertSame('FEF08A', $sheet->getStyle($cell)->getFill()->getStartColor()->getRGB());
                $this->assertStringContainsString('WAJIB DIISI', $sheet->getComment($cell)->getText()->getPlainText());
            }

            // Catatan petunjuk kuning ada di W1
            $this->assertStringContainsString('KUNING', (string) $sheet->getCell('W1')->getValue());

            // Dropdown referensi aktif pada B2 (kategori), F2 (lokasi), O2 (pengelola), S2 (kondisi), U2 (departemen), J2 (tipe_grup)
            foreach (['B2', 'F2', 'O2', 'S2', 'U2', 'J2'] as $cell) {
                $validation = $sheet->getCell($cell)->getDataValidation();
                $this->assertSame(DataValidation::TYPE_LIST, $validation->getType());
                $this->assertStringContainsString("'Referensi'!", $validation->getFormula1());
            }

            // Sheet Referensi berisi data master
            $refSheet = $spreadsheet->getSheet(1);
            $this->assertSame('Furnitur', $refSheet->getCell('A2')->getValue());
            $this->assertSame('Aula Utama', $refSheet->getCell('B2')->getValue());
            $this->assertSame('Seksi Sarpras', $refSheet->getCell('C2')->getValue());
            $this->assertSame('Baik', $refSheet->getCell('D2')->getValue());
            $this->assertSame('Pemuda', $refSheet->getCell('E2')->getValue());

            // Isi 2 baris aset ke template lalu simpan & import balik
            $sheet->fromArray([
                ['Kursi Lipat Chitose', 'Furnitur', 'Kursi aula', null, null, 'Aula Utama', 'Ibadah', null, 5, 'grup', null, null, 'Kas Paroki', null, 'Seksi Sarpras', 2026, 1250000, 250000, 'Baik', null, 'Pemuda'],
                ['Meja Rapat', 'Furnitur', 'Meja kayu', null, null, 'Aula Utama', 'Rapat', null, 2, 'grup', null, null, 'Kas Paroki', null, 'Seksi Sarpras', 2026, 0, 500000, 'Baik', null, 'Pemuda'],
            ], null, 'A2');

            IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

            $import = new DataAsetImport();
            Excel::import($import, $tmpPath);

            $this->assertSame(2, $import->getImportedCount());
            $this->assertSame(0, $import->getSkippedCount());
            $this->assertSame([], $import->getErrors());

            // Pastikan setiap aset otomatis punya unit QR 1-per-1 sesuai jumlah_barang
            $kursi = DataAsetKolektif::where('nama_aset', 'Kursi Lipat Chitose')->firstOrFail();
            $this->assertSame(5, $kursi->units()->count());

            $meja = DataAsetKolektif::where('nama_aset', 'Meja Rapat')->firstOrFail();
            $this->assertSame(2, $meja->units()->count());
            $this->assertEquals(1000000, (float) $meja->nilai_pengadaan_total);
        } finally {
            @unlink($tmpPath);
        }
    }
}
