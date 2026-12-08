<?php

namespace Tests\Feature;

use App\Exports\DataAsetTemplateExport;
use App\Exports\LaporanDataAsetExport;
use App\Models\DataAsetKolektif;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterKondisi;
use App\Models\MasterLokasi;
use App\Models\MasterPengelola;
use App\Models\Role;
use App\Models\User;
use App\Services\DataAsetService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleAndDepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected Department $deptA;
    protected Department $deptB;
    protected User $adminAset;
    protected User $adminDivisiA;
    protected User $peminjam;
    protected DataAsetKolektif $asetA;
    protected DataAsetKolektif $asetB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(RoleAndDepartmentSeeder::class);

        $this->deptA = Department::create(['code' => '90', 'name' => 'Bidang Digital', 'type' => 'Bidang']);
        $this->deptB = Department::create(['code' => '10', 'name' => 'Bidang Peribadatan', 'type' => 'Bidang']);

        $kategori = MasterKategori::create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $lokasi = MasterLokasi::create(['nama_lokasi' => 'Ruang Komsos', 'kode_lokasi' => 'RK', 'is_active' => true]);
        $kondisi = MasterKondisi::create(['nama_kondisi' => 'Baik', 'is_active' => true]);
        $pengelola = MasterPengelola::create(['nama_pengelola' => 'Tim Aset', 'kode_pengelola' => 'TA001', 'is_active' => true]);

        $adminAsetRole = Role::where('slug', 'admin-aset')->firstOrFail();
        $adminDivisiRole = Role::where('slug', 'admin-divisi')->firstOrFail();
        $peminjamRole = Role::where('slug', 'peminjam')->firstOrFail();

        $this->adminAset = User::create([
            'name' => 'Ketua Tim Aset',
            'username' => 'admin.aset',
            'email' => 'timaset@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $adminAsetRole->id,
            'department_id' => $this->deptA->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $this->adminDivisiA = User::create([
            'name' => 'Admin Digital',
            'username' => 'admin.digital',
            'email' => 'digital@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $adminDivisiRole->id,
            'department_id' => $this->deptA->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $this->peminjam = User::create([
            'name' => 'Anggota OMK',
            'username' => 'peminjam.omk',
            'email' => 'peminjam@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $peminjamRole->id,
            'department_id' => $this->deptA->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $service = app(DataAsetService::class);
        $this->asetA = $service->createAset([
            'nama_aset' => 'Kamera Bidang Digital',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'kondisi_id' => $kondisi->id,
            'pengelola_id' => $pengelola->id,
            'department_id' => $this->deptA->id,
            'jumlah_barang' => 2,
            'tahun_pengadaan' => 2026,
            'nilai_pengadaan_per_unit' => 1000000,
            'nilai_pengadaan_total' => 2000000,
            'is_active' => true,
        ]);

        $this->asetB = $service->createAset([
            'nama_aset' => 'Piala Misa Peribadatan',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'kondisi_id' => $kondisi->id,
            'pengelola_id' => $pengelola->id,
            'department_id' => $this->deptB->id,
            'jumlah_barang' => 1,
            'tahun_pengadaan' => 2026,
            'nilai_pengadaan_per_unit' => 500000,
            'nilai_pengadaan_total' => 500000,
            'is_active' => true,
        ]);
    }

    public function test_admin_tim_aset_can_access_all_divisions_reports_and_pemusnahan_but_not_it_settings(): void
    {
        $this->actingAs($this->adminAset);

        // Dapat melihat aset & laporan SEMUA divisi
        $this->get(route('laporan.data-aset.index'))
            ->assertStatus(200)
            ->assertSee('Kamera Bidang Digital')
            ->assertSee('Piala Misa Peribadatan')
            ->assertDontSee('Cakupan Data Khusus Divisi');

        // Dapat mengakses Pemusnahan (termasuk tombol Catat Pemusnahan) & Master Data read-only (tanpa tombol Tambah/Edit/Hapus)
        $this->get(route('transaksi.pemusnahan.index'))->assertStatus(200)->assertSee('Catat Pemusnahan');
        $this->get(route('transaksi.pemusnahan.create'))->assertStatus(200);

        $this->get(route('master.kategori.index'))->assertStatus(200)->assertDontSee('Tambah Kategori')->assertDontSee('/master/kategori/' . $this->asetA->kategori_id . '/edit');
        $this->get(route('master.lokasi.index'))->assertStatus(200)->assertDontSee('Tambah Lokasi')->assertDontSee('/master/lokasi/' . $this->asetA->lokasi_id . '/edit');
        $this->get(route('master.kondisi.index'))->assertStatus(200)->assertDontSee('Tambah Kondisi')->assertDontSee('/master/kondisi/' . $this->asetA->kondisi_id . '/edit');
        $this->get(route('master.pengelola.index'))->assertStatus(200)->assertDontSee('Tambah Pengelola')->assertDontSee('/master/pengelola/' . $this->asetA->pengelola_id . '/edit');
        $this->get(route('master.pengelola.show', $this->asetA->pengelola_id))->assertStatus(200)->assertDontSee('/master/pengelola/' . $this->asetA->pengelola_id . '/edit');
        $this->get(route('master.departments.index'))->assertStatus(200)->assertDontSee('Tambah Departemen')->assertDontSee('/master/departments/' . $this->deptA->id . '/edit');

        // TIDAK boleh ubah Master Data atau masuk Pengaturan IT
        $this->get(route('master.kategori.create'))->assertStatus(403);
        $this->get(route('user-management.index'))->assertStatus(403);
        $this->get(route('roles.index'))->assertStatus(403);
        $this->get(route('settings.index'))->assertStatus(403);
    }

    public function test_admin_divisi_sees_only_own_division_in_reports_excel_and_template_with_clear_label(): void
    {
        $this->actingAs($this->adminDivisiA);

        // Laporan Data Aset hanya menampilkan aset Divisi A + banner khusus divisi
        $this->get(route('laporan.data-aset.index'))
            ->assertStatus(200)
            ->assertSee('Cakupan Data Khusus Divisi')
            ->assertSee('90 - Bidang Digital')
            ->assertSee('Kamera Bidang Digital')
            ->assertDontSee('Piala Misa Peribadatan');

        // Print QR hanya menampilkan aset Divisi A + label khusus divisi
        $this->get(route('laporan.print-qr.generate'))
            ->assertStatus(200)
            ->assertSee('Khusus Divisi: 90 - Bidang Digital')
            ->assertSee('Kamera Bidang Digital')
            ->assertDontSee('Piala Misa Peribadatan');

        // TIDAK boleh mengakses Pemusnahan atau Pengaturan IT
        $this->get(route('transaksi.pemusnahan.index'))->assertStatus(403);
        $this->get(route('user-management.index'))->assertStatus(403);

        // Export Excel Laporan Data Aset menyertakan header keterangan khusus divisi
        $reportBinary = Excel::raw(
            new LaporanDataAsetExport(collect([$this->asetA]), $this->adminDivisiA->getDivisionScopeLabel()),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $tmpReport = storage_path('framework/testing/report-div-' . uniqid() . '.xlsx');
        if (!is_dir(dirname($tmpReport))) {
            mkdir(dirname($tmpReport), 0755, true);
        }
        file_put_contents($tmpReport, $reportBinary);

        try {
            $spreadsheet = IOFactory::load($tmpReport);
            $sheet = $spreadsheet->getSheet(0);
            $this->assertStringContainsString('KHUSUS DIVISI: 90 - Bidang Digital', (string) $sheet->getCell('A1')->getValue());
            $this->assertSame('Kode Aset', $sheet->getCell('A4')->getValue());
            $this->assertSame('Kamera Bidang Digital', $sheet->getCell('B5')->getValue());
        } finally {
            @unlink($tmpReport);
        }

        // Template Import Excel untuk Admin Divisi hanya berisi departemen divisinya + catatan khusus divisi
        $tplBinary = Excel::raw(new DataAsetTemplateExport($this->adminDivisiA), \Maatwebsite\Excel\Excel::XLSX);
        $tmpTpl = storage_path('framework/testing/tpl-div-' . uniqid() . '.xlsx');
        file_put_contents($tmpTpl, $tplBinary);

        try {
            $spreadsheet = IOFactory::load($tmpTpl);
            $tplSheet = $spreadsheet->getSheet(0);
            $refSheet = $spreadsheet->getSheet(1);

            $this->assertStringContainsString('KHUSUS DIVISI 90 - Bidang Digital', (string) $tplSheet->getCell('W1')->getValue());
            $this->assertSame('Bidang Digital', $refSheet->getCell('E2')->getValue());
            $this->assertNull($refSheet->getCell('E3')->getValue());
        } finally {
            @unlink($tmpTpl);
        }
    }

    public function test_peminjam_cannot_access_reports_pemusnahan_or_master_data(): void
    {
        $this->actingAs($this->peminjam);

        $this->get(route('data-aset.index'))->assertStatus(200)->assertDontSee(route('data-aset.create'));
        $this->get(route('data-aset.show', $this->asetA->id))->assertStatus(200)->assertDontSee(route('data-aset.edit', $this->asetA->id));
        $this->get(route('transaksi.peminjaman.index'))->assertStatus(200);

        $this->get(route('laporan.data-aset.index'))->assertStatus(403);
        $this->get(route('laporan.print-qr.index'))->assertStatus(403);
        $this->get(route('transaksi.pemusnahan.index'))->assertStatus(403);
        $this->get(route('master.kategori.index'))->assertStatus(403);
        $this->get(route('user-management.index'))->assertStatus(403);
    }
}
