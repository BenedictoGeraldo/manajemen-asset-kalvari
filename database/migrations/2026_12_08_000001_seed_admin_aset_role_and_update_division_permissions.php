<?php

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RoleAndDepartmentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Menambahkan role "Admin Tim Aset" (slug: admin-aset) dan melengkapi permission
 * "Admin Divisi" secara otomatis saat deploy (`php artisan migrate --force`),
 * tanpa menghapus role/user yang sudah ada di database.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Pastikan seluruh permission yang dibutuhkan tersedia di database production
        $allNeededPermissions = array_unique(array_merge(
            RoleAndDepartmentSeeder::ADMIN_ASET_PERMISSIONS,
            RoleAndDepartmentSeeder::ADMIN_DIVISI_PERMISSIONS,
            RoleAndDepartmentSeeder::PEMINJAM_PERMISSIONS
        ));

        foreach ($allNeededPermissions as $permName) {
            Permission::firstOrCreate(
                ['name' => $permName],
                [
                    'slug' => Str::slug($permName),
                    'display_name' => Str::title(str_replace(['.', '_', '-'], ' ', $permName)),
                    'group' => $this->resolveGroup($permName),
                ]
            );
        }

        $adminAset = Role::firstOrCreate(
            ['slug' => 'admin-aset'],
            [
                'name' => 'Admin Tim Aset',
                'description' => 'Admin utama Tim Aset Paroki yang mengelola seluruh aset, transaksi, pemusnahan, dan laporan gereja (Master Data read-only, tanpa Pengaturan IT)',
            ]
        );

        $adminAsetPerms = Permission::whereIn('name', RoleAndDepartmentSeeder::ADMIN_ASET_PERMISSIONS)->get();
        if ($adminAsetPerms->isNotEmpty()) {
            $adminAset->permissions()->sync(
                $adminAsetPerms->mapWithKeys(fn ($p) => [
                    $p->id => [
                        'can_read' => true,
                        'can_create' => true,
                        'can_update' => true,
                        'can_delete' => true,
                    ],
                ])->toArray()
            );
        }

        $adminDivisi = Role::firstOrCreate(
            ['slug' => 'admin-divisi'],
            [
                'name' => 'Admin Divisi',
                'description' => 'Admin khusus untuk mengelola aset, transaksi, dan laporan divisinya sendiri',
            ]
        );

        $divisiPerms = Permission::whereIn('name', RoleAndDepartmentSeeder::ADMIN_DIVISI_PERMISSIONS)->get();
        if ($divisiPerms->isNotEmpty()) {
            $adminDivisi->permissions()->syncWithoutDetaching(
                $divisiPerms->mapWithKeys(fn ($p) => [
                    $p->id => [
                        'can_read' => true,
                        'can_create' => true,
                        'can_update' => true,
                        'can_delete' => true,
                    ],
                ])->toArray()
            );
        }

        $peminjam = Role::firstOrCreate(
            ['slug' => 'peminjam'],
            [
                'name' => 'Peminjam',
                'description' => 'User biasa yang hanya bisa melihat aset dan mengajukan permintaan',
            ]
        );

        if ($peminjam->permissions()->count() === 0) {
            $peminjamPerms = Permission::whereIn('name', RoleAndDepartmentSeeder::PEMINJAM_PERMISSIONS)->get();
            $peminjam->permissions()->sync(
                $peminjamPerms->mapWithKeys(fn ($p) => [
                    $p->id => [
                        'can_read' => true,
                        'can_create' => true,
                        'can_update' => false,
                        'can_delete' => false,
                    ],
                ])->toArray()
            );
        }
    }

    public function down(): void
    {
        // Tidak menghapus role di rollback agar tidak memutus user yang sudah memakai role tersebut.
    }

    private function resolveGroup(string $permName): string
    {
        if (str_starts_with($permName, 'laporan.')) {
            return 'Laporan';
        }
        if (str_starts_with($permName, 'transaksi.')) {
            return 'Data Transaksional';
        }
        if (str_starts_with($permName, 'master.')) {
            return 'Master Data';
        }
        if (str_starts_with($permName, 'data-aset.')) {
            return 'Data Aset';
        }

        return 'Dashboard';
    }
};
