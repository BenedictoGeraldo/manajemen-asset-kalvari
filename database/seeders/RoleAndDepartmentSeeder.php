<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Department;
use App\Models\Permission;

class RoleAndDepartmentSeeder extends Seeder
{
    public const ADMIN_ASET_PERMISSIONS = [
        'dashboard.view',
        'data-aset.view', 'data-aset.create', 'data-aset.edit', 'data-aset.delete', 'data-aset.export',
        // Master Data (Read-Only)
        'master.kategori.view', 'master.lokasi.view', 'master.kondisi.view', 'master.pengelola.view', 'master.departments.view',
        // Transaksi (Penuh - seluruh gereja termasuk Pemusnahan)
        'transaksi.pembelian.view', 'transaksi.pembelian.create', 'transaksi.pembelian.edit',
        'transaksi.pembelian.delete', 'transaksi.pembelian.approve', 'transaksi.pembelian.reject', 'transaksi.pembelian.export',
        'transaksi.peminjaman.view', 'transaksi.peminjaman.create', 'transaksi.peminjaman.edit',
        'transaksi.peminjaman.delete', 'transaksi.peminjaman.approve', 'transaksi.peminjaman.handover',
        'transaksi.peminjaman.return', 'transaksi.peminjaman.export',
        'transaksi.pemeliharaan.view', 'transaksi.pemeliharaan.create', 'transaksi.pemeliharaan.edit',
        'transaksi.pemeliharaan.delete', 'transaksi.pemeliharaan.approve', 'transaksi.pemeliharaan.process',
        'transaksi.pemeliharaan.complete', 'transaksi.pemeliharaan.export',
        'transaksi.mutasi_aset.view', 'transaksi.mutasi_aset.create', 'transaksi.mutasi_aset.edit',
        'transaksi.mutasi_aset.delete', 'transaksi.mutasi_aset.approve', 'transaksi.mutasi_aset.process',
        'transaksi.mutasi_aset.complete', 'transaksi.mutasi_aset.export',
        'transaksi.pemusnahan.view', 'transaksi.pemusnahan.create', 'transaksi.pemusnahan.delete', 'transaksi.pemusnahan.approve',
        // Laporan & Print QR (seluruh gereja)
        'laporan.data-aset.view', 'laporan.mutasi-aset.view', 'laporan.pembelian.view',
        'laporan.pemusnahan.view', 'laporan.print-qr.view',
    ];

    public const ADMIN_DIVISI_PERMISSIONS = [
        'dashboard.view',
        'data-aset.view', 'data-aset.create', 'data-aset.edit', 'data-aset.delete', 'data-aset.export',
        // Master Data (Read-Only)
        'master.kategori.view', 'master.lokasi.view', 'master.kondisi.view', 'master.pengelola.view', 'master.departments.view',
        // Transaksi (khusus divisinya sendiri, tanpa Pemusnahan)
        'transaksi.pembelian.view', 'transaksi.pembelian.create', 'transaksi.pembelian.edit',
        'transaksi.pembelian.delete', 'transaksi.pembelian.approve', 'transaksi.pembelian.reject', 'transaksi.pembelian.export',
        'transaksi.peminjaman.view', 'transaksi.peminjaman.create', 'transaksi.peminjaman.edit',
        'transaksi.peminjaman.delete', 'transaksi.peminjaman.approve', 'transaksi.peminjaman.handover',
        'transaksi.peminjaman.return', 'transaksi.peminjaman.export',
        'transaksi.pemeliharaan.view', 'transaksi.pemeliharaan.create', 'transaksi.pemeliharaan.edit',
        'transaksi.pemeliharaan.delete', 'transaksi.pemeliharaan.approve', 'transaksi.pemeliharaan.process',
        'transaksi.pemeliharaan.complete', 'transaksi.pemeliharaan.export',
        'transaksi.mutasi_aset.view', 'transaksi.mutasi_aset.create', 'transaksi.mutasi_aset.edit',
        'transaksi.mutasi_aset.delete', 'transaksi.mutasi_aset.approve', 'transaksi.mutasi_aset.process',
        'transaksi.mutasi_aset.complete', 'transaksi.mutasi_aset.export',
        // Laporan & Print QR (otomatis terfilter khusus divisinya sendiri)
        'laporan.data-aset.view', 'laporan.mutasi-aset.view', 'laporan.pembelian.view',
        'laporan.pemusnahan.view', 'laporan.print-qr.view',
    ];

    public const PEMINJAM_PERMISSIONS = [
        'dashboard.view',
        'data-aset.view',
        // Data Transaksional — hanya view (milik sendiri) + create
        'transaksi.pembelian.view', 'transaksi.pembelian.create',
        'transaksi.peminjaman.view', 'transaksi.peminjaman.create',
        'transaksi.pemeliharaan.view', 'transaksi.pemeliharaan.create',
        'transaksi.mutasi_aset.view', 'transaksi.mutasi_aset.create',
    ];

    public function run(): void
    {
        // 1. Create Default Departments
        $departments = [
            ['name' => 'Pemuda', 'type' => 'Komisi', 'code' => 'K-PMD'],
            ['name' => 'Remaja', 'type' => 'Komisi', 'code' => 'K-RMJ'],
            ['name' => 'Sekolah Minggu', 'type' => 'Komisi', 'code' => 'K-SM'],
            ['name' => 'Musik & Multimedia', 'type' => 'Bidang', 'code' => 'B-MSK'],
            ['name' => 'Ibadah', 'type' => 'Bidang', 'code' => 'B-IBD'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['code' => $dept['code']], $dept);
        }

        // 2. Create Roles
        $adminAsetRole = Role::firstOrCreate(
            ['slug' => 'admin-aset'],
            ['name' => 'Admin Tim Aset', 'description' => 'Admin utama Tim Aset Paroki yang mengelola seluruh aset, transaksi, pemusnahan, dan laporan gereja (Master Data read-only, tanpa Pengaturan IT)']
        );

        $adminDivisiRole = Role::firstOrCreate(
            ['slug' => 'admin-divisi'],
            ['name' => 'Admin Divisi', 'description' => 'Admin khusus untuk mengelola aset, transaksi, dan laporan divisinya sendiri']
        );

        $peminjamRole = Role::firstOrCreate(
            ['slug' => 'peminjam'],
            ['name' => 'Peminjam', 'description' => 'User biasa yang hanya bisa melihat aset dan mengajukan permintaan']
        );

        // 3. Assign Permissions
        $this->syncPermissions($adminAsetRole, self::ADMIN_ASET_PERMISSIONS, true);
        $this->syncPermissions($adminDivisiRole, self::ADMIN_DIVISI_PERMISSIONS, true);
        $this->syncPermissions($peminjamRole, self::PEMINJAM_PERMISSIONS, false);
    }

    private function syncPermissions(Role $role, array $permissionNames, bool $canModify): void
    {
        $permissions = Permission::whereIn('name', $permissionNames)->get();

        $role->permissions()->sync(
            $permissions->mapWithKeys(fn ($p) => [
                $p->id => [
                    'can_read' => true,
                    'can_create' => true,
                    'can_update' => $canModify,
                    'can_delete' => $canModify,
                ],
            ])->toArray()
        );
    }
}
