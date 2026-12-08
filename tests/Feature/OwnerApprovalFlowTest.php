<?php

namespace Tests\Feature;

use App\Enums\PeminjamanStatus;
use App\Models\DataAsetKolektif;
use App\Models\Department;
use App\Models\MasterKategori;
use App\Models\MasterKondisi;
use App\Models\MasterLokasi;
use App\Models\MasterPengelola;
use App\Models\Role;
use App\Models\TransaksiOwnerApproval;
use App\Models\User;
use App\Services\DataAsetService;
use App\Services\MutasiAsetService;
use App\Services\PemeliharaanService;
use App\Services\PeminjamanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $ownerA;
    protected User $ownerB;
    protected User $otherUser;
    protected Department $department;
    protected MasterKategori $kategori;
    protected MasterLokasi $lokasiAwal;
    protected MasterLokasi $lokasiTujuan;
    protected MasterKondisi $kondisi;
    protected MasterPengelola $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::create(['code' => 'K-KMS', 'name' => 'Komsos', 'type' => 'Komisi']);
        $this->kategori = MasterKategori::create(['nama_kategori' => 'Multimedia', 'is_active' => true]);
        $this->lokasiAwal = MasterLokasi::create(['nama_lokasi' => 'Ruang Komsos', 'kode_lokasi' => 'RK', 'is_active' => true]);
        $this->lokasiTujuan = MasterLokasi::create(['nama_lokasi' => 'Aula Paroki', 'kode_lokasi' => 'AP', 'is_active' => true]);
        $this->kondisi = MasterKondisi::create(['nama_kondisi' => 'Baik', 'is_active' => true]);
        $this->pengelola = MasterPengelola::create(['nama_pengelola' => 'Seksi Komsos', 'kode_pengelola' => 'KMS001', 'is_active' => true]);

        $adminRole = Role::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Super Admin']);
        $userRole = Role::firstOrCreate(['slug' => 'peminjam'], ['name' => 'Peminjam']);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'super.admin',
            'email' => 'admin@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->ownerA = User::create([
            'name' => 'Pak Budi',
            'username' => 'pak.budi',
            'email' => 'budi@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $this->ownerB = User::create([
            'name' => 'Bu Ani',
            'username' => 'bu.ani',
            'email' => 'ani@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $this->otherUser = User::create([
            'name' => 'Staf Lain',
            'username' => 'staf.lain',
            'email' => 'staf@kalvari.org',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'is_super_admin' => false,
            'is_active' => true,
        ]);
    }

    private function createAset(array $overrides = []): DataAsetKolektif
    {
        return app(DataAsetService::class)->createAset(array_merge([
            'nama_aset' => 'Kamera Sony',
            'kategori_id' => $this->kategori->id,
            'lokasi_id' => $this->lokasiAwal->id,
            'kondisi_id' => $this->kondisi->id,
            'pengelola_id' => $this->pengelola->id,
            'department_id' => $this->department->id,
            'jumlah_barang' => 2,
            'tipe_grup' => 'individual',
            'tahun_pengadaan' => 2026,
            'nilai_pengadaan_per_unit' => 5000000,
            'nilai_pengadaan_total' => 10000000,
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_GEREJA,
            'is_active' => true,
        ], $overrides));
    }

    public function test_church_owned_asset_uses_single_stage_approval(): void
    {
        $this->actingAs($this->superAdmin);
        $aset = $this->createAset(['nama_aset' => 'Kursi Gereja']);

        $peminjaman = app(PeminjamanService::class)->create([
            'tanggal_pengajuan' => now()->toDateString(),
            'nama_peminjam' => 'Seksi Liturgi',
            'keperluan' => 'Misa',
            'items' => [['data_aset_kolektif_id' => $aset->id, 'jumlah' => 1]],
        ], $this->superAdmin->id);

        $this->assertSame(0, $peminjaman->ownerApprovals()->count());

        $approved = app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
        $this->assertSame(PeminjamanStatus::DISETUJUI, $approved->status);
    }

    public function test_private_asset_peminjaman_requires_two_stage_approval(): void
    {
        $this->actingAs($this->superAdmin);
        $aset = $this->createAset([
            'nama_aset' => 'Kamera Pribadi Pak Budi',
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
            'pemilik_user_id' => $this->ownerA->id,
            'kontak_pemilik' => '081234567890',
        ]);

        $peminjaman = app(PeminjamanService::class)->create([
            'tanggal_pengajuan' => now()->toDateString(),
            'nama_peminjam' => 'OMK Kalvari',
            'keperluan' => 'Dokumentasi',
            'items' => [['data_aset_kolektif_id' => $aset->id, 'jumlah' => 1]],
        ], $this->superAdmin->id);

        $approval = $peminjaman->ownerApprovals()->firstOrFail();
        $this->assertSame(TransaksiOwnerApproval::STATUS_PENDING, $approval->status);
        $this->assertSame('Pak Budi', $approval->nama_pemilik);

        // Tahap 2 oleh Admin HARUS diblokir sebelum pemilik menyetujui
        try {
            app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
            $this->fail('Admin seharusnya belum bisa menyetujui sebelum izin pemilik diberikan.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Menunggu izin pemilik', $e->getMessage());
        }

        // User lain yang bukan pemilik tidak boleh menyetujui
        $this->actingAs($this->otherUser)
            ->post(route('persetujuan-pemilik.approve', $approval->id))
            ->assertSessionHas('error');
        $this->assertSame(TransaksiOwnerApproval::STATUS_PENDING, $approval->fresh()->status);

        // Pak Budi (pemilik sah) menyetujui Tahap 1
        $this->actingAs($this->ownerA)
            ->post(route('persetujuan-pemilik.approve', $approval->id), ['catatan' => 'Silakan dipakai hati-hati'])
            ->assertSessionHas('success');

        $approval->refresh();
        $this->assertSame(TransaksiOwnerApproval::STATUS_APPROVED, $approval->status);
        $this->assertFalse($approval->is_offline_confirmation);

        // Kini Tahap 2 oleh Admin berhasil
        $approved = app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
        $this->assertSame(PeminjamanStatus::DISETUJUI, $approved->status);
    }

    public function test_mutasi_rejection_by_owner_rejects_parent_and_pemeliharaan_two_stage_succeeds(): void
    {
        $this->actingAs($this->superAdmin);
        $aset = $this->createAset([
            'nama_aset' => 'Keyboard Titipan',
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
            'pemilik_user_id' => $this->ownerA->id,
        ]);

        // 1. Mutasi Aset ditolak pemilik -> transaksi mutasi otomatis jadi 'ditolak'
        $mutasi = app(MutasiAsetService::class)->create([
            'data_aset_kolektif_id' => $aset->id,
            'tanggal_mutasi' => now()->toDateString(),
            'lokasi_baru_id' => $this->lokasiTujuan->id,
            'alasan' => 'Pindah ke aula',
        ], $this->superAdmin->id);

        $mutasiApproval = $mutasi->ownerApprovals()->firstOrFail();

        $this->actingAs($this->ownerA)
            ->post(route('persetujuan-pemilik.reject', $mutasiApproval->id), ['alasan' => 'Jangan dipindah dulu'])
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $mutasi->fresh()->status);
        $this->assertStringContainsString('Jangan dipindah dulu', (string) $mutasi->fresh()->catatan_approval);

        // 2. Pemeliharaan Aset: blokir Admin -> Pemilik setuju -> Admin setuju
        $pemeliharaan = app(PemeliharaanService::class)->create([
            'data_aset_kolektif_id' => $aset->id,
            'tanggal_pengajuan' => now()->toDateString(),
            'jenis_pemeliharaan' => 'perbaikan',
            'prioritas' => 'sedang',
            'keluhan' => 'Tuts macet',
        ], $this->superAdmin->id);

        $pemApproval = $pemeliharaan->ownerApprovals()->firstOrFail();

        try {
            app(PemeliharaanService::class)->approve($pemeliharaan->id, $this->superAdmin->id);
            $this->fail('Admin seharusnya belum bisa menyetujui pemeliharaan sebelum izin pemilik.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Menunggu izin pemilik', $e->getMessage());
        }

        $this->actingAs($this->ownerA)
            ->post(route('persetujuan-pemilik.approve', $pemApproval->id))
            ->assertSessionHas('success');

        $approvedPem = app(PemeliharaanService::class)->approve($pemeliharaan->id, $this->superAdmin->id);
        $this->assertSame('disetujui', $approvedPem->status);
    }

    public function test_multi_item_peminjaman_requires_all_owners_to_approve(): void
    {
        $this->actingAs($this->superAdmin);
        $asetA = $this->createAset([
            'nama_aset' => 'Speaker Pak Budi',
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
            'pemilik_user_id' => $this->ownerA->id,
        ]);
        $asetB = $this->createAset([
            'nama_aset' => 'Mic Bu Ani',
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
            'pemilik_user_id' => $this->ownerB->id,
        ]);

        $peminjaman = app(PeminjamanService::class)->create([
            'tanggal_pengajuan' => now()->toDateString(),
            'nama_peminjam' => 'Paduan Suara',
            'keperluan' => 'Latihan',
            'items' => [
                ['data_aset_kolektif_id' => $asetA->id, 'jumlah' => 1],
                ['data_aset_kolektif_id' => $asetB->id, 'jumlah' => 1],
            ],
        ], $this->superAdmin->id);

        $this->assertSame(2, $peminjaman->ownerApprovals()->count());

        $approvalA = $peminjaman->ownerApprovals()->where('pemilik_user_id', $this->ownerA->id)->firstOrFail();
        $approvalB = $peminjaman->ownerApprovals()->where('pemilik_user_id', $this->ownerB->id)->firstOrFail();

        // Hanya Owner A yang setuju -> Admin masih diblokir
        $this->actingAs($this->ownerA)->post(route('persetujuan-pemilik.approve', $approvalA->id));

        try {
            app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
            $this->fail('Admin seharusnya masih diblokir karena Bu Ani belum menyetujui.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Bu Ani', $e->getMessage());
        }

        // Owner B menyetujui -> kini Admin bisa menyetujui
        $this->actingAs($this->ownerB)->post(route('persetujuan-pemilik.approve', $approvalB->id));

        $approved = app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
        $this->assertSame(PeminjamanStatus::DISETUJUI, $approved->status);
    }

    public function test_external_owner_without_account_requires_offline_note_and_blocks_pemusnahan(): void
    {
        $this->actingAs($this->superAdmin);
        $aset = $this->createAset([
            'nama_aset' => 'Genset Titipan Umat',
            'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
            'pemilik_user_id' => null,
            'nama_pemilik' => 'Bpk. Anton',
            'kontak_pemilik' => '081111222333',
        ]);

        // 1. Diblokir dari Pemusnahan
        $this->post(route('transaksi.pemusnahan.store'), [
            'aset_id' => $aset->id,
            'jumlah_dimusnahkan' => 1,
            'tanggal_pemusnahan' => now()->toDateString(),
            'alasan_pemusnahan' => 'Rusak',
            'metode_pemusnahan' => 'Dibuang',
            'penanggung_jawab' => 'Admin',
        ])->assertSessionHas('error');
        $this->assertSame(2, $aset->fresh()->jumlah_barang);

        // 2. Konfirmasi offline wajib catatan
        $peminjaman = app(PeminjamanService::class)->create([
            'tanggal_pengajuan' => now()->toDateString(),
            'nama_peminjam' => 'Panitia Natal',
            'keperluan' => 'Acara',
            'items' => [['data_aset_kolektif_id' => $aset->id, 'jumlah' => 1]],
        ], $this->superAdmin->id);

        $approval = $peminjaman->ownerApprovals()->firstOrFail();

        // Tanpa catatan -> gagal
        $this->post(route('persetujuan-pemilik.approve', $approval->id), ['catatan' => ''])
            ->assertSessionHas('error');
        $this->assertSame(TransaksiOwnerApproval::STATUS_PENDING, $approval->fresh()->status);

        // Dengan catatan WA -> sukses & tercatat offline
        $this->post(route('persetujuan-pemilik.approve', $approval->id), ['catatan' => 'Diizinkan via WA tgl 5 Des'])
            ->assertSessionHas('success');

        $approval->refresh();
        $this->assertSame(TransaksiOwnerApproval::STATUS_APPROVED, $approval->status);
        $this->assertTrue($approval->is_offline_confirmation);

        $approved = app(PeminjamanService::class)->approve($peminjaman->id, $this->superAdmin->id);
        $this->assertSame(PeminjamanStatus::DISETUJUI, $approved->status);
    }

    public function test_all_new_and_updated_pages_render_200_with_strict_lazy_loading_enabled(): void
    {
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(true);

        try {
            $this->actingAs($this->superAdmin);
            $aset = $this->createAset([
                'nama_aset' => 'Kamera Pribadi Smoke Test',
                'status_kepemilikan' => DataAsetKolektif::KEPEMILIKAN_PRIBADI,
                'pemilik_user_id' => $this->ownerA->id,
                'kontak_pemilik' => '081200001111',
                'jumlah_barang' => 3,
            ]);
            $unit = $aset->units()->firstOrFail();

            $peminjaman = app(PeminjamanService::class)->create([
                'tanggal_pengajuan' => now()->toDateString(),
                'nama_peminjam' => 'OMK',
                'keperluan' => 'Dokumentasi',
                'items' => [['data_aset_kolektif_id' => $aset->id, 'jumlah' => 1]],
            ], $this->superAdmin->id);

            $mutasi = app(MutasiAsetService::class)->create([
                'data_aset_kolektif_id' => $aset->id,
                'tanggal_mutasi' => now()->toDateString(),
                'lokasi_baru_id' => $this->lokasiTujuan->id,
                'alasan' => 'Pindah sementara',
            ], $this->superAdmin->id);

            $pemeliharaan = app(PemeliharaanService::class)->create([
                'data_aset_kolektif_id' => $aset->id,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pemeliharaan' => 'perbaikan',
                'prioritas' => 'sedang',
                'keluhan' => 'Cek lensa',
            ], $this->superAdmin->id);

            // Render semua halaman sebagai Super Admin
            $this->get(route('data-aset.index'))->assertStatus(200)->assertSee('Titipan')->assertSee('3 unit QR');
            $this->get(route('data-aset.create'))->assertStatus(200)->assertSee('Status Kepemilikan Aset');
            $this->get(route('data-aset.edit', $aset->id))->assertStatus(200)->assertSee('Status Kepemilikan Aset');
            $this->get(route('data-aset.show', $aset->id))->assertStatus(200)->assertSee('Kepemilikan Aset')->assertSee('Unit per Barang');
            $this->get(route('data-aset.units.edit', [$aset->id, $unit->id]))->assertStatus(200);
            $this->get(route('data-aset.units.print', $aset->id))->assertStatus(200)->assertSee($unit->kode_unit);
            $this->get(route('data-aset.import.form'))->assertStatus(200);
            $this->get(route('data-aset.template'))->assertStatus(200);
            $this->get(route('qr.scan', $aset->id))->assertStatus(200)->assertSee('Milik Pribadi');
            $this->get(route('qr.unit.scan', $unit->kode_unit))->assertStatus(200)->assertSee('Milik Pribadi');
            $this->get(route('transaksi.peminjaman.show', $peminjaman->id))->assertStatus(200)->assertSee('Menunggu Izin Pemilik');
            $this->get(route('transaksi.mutasi_aset.index'))->assertStatus(200);
            $this->get(route('transaksi.mutasi_aset.show', $mutasi->id))->assertStatus(200)->assertSee('Menunggu Izin Pemilik');
            $this->get(route('transaksi.pemeliharaan.show', $pemeliharaan->id))->assertStatus(200)->assertSee('Menunggu Izin Pemilik');
            $this->get(route('persetujuan-pemilik.index'))->assertStatus(200)->assertSee('Kamera Pribadi Smoke Test');

            // Render halaman Persetujuan Pemilik sebagai user pemilik biasa (non-Super-Admin)
            $this->actingAs($this->ownerA)
                ->get(route('persetujuan-pemilik.index'))
                ->assertStatus(200)
                ->assertSee('Kamera Pribadi Smoke Test')
                ->assertSee('OMK');

            // User lain tanpa aset milik pribadi melihat daftar kosong
            $this->actingAs($this->otherUser)
                ->get(route('persetujuan-pemilik.index'))
                ->assertStatus(200)
                ->assertDontSee('Kamera Pribadi Smoke Test');
        } finally {
            \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);
        }
    }
}
