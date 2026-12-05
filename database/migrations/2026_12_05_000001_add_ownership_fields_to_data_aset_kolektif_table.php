<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_aset_kolektif', function (Blueprint $table) {
            if (!Schema::hasColumn('data_aset_kolektif', 'status_kepemilikan')) {
                $table->string('status_kepemilikan', 30)->default('milik_gereja')->after('pengelola_id');
                $table->index('status_kepemilikan');
            }
            if (!Schema::hasColumn('data_aset_kolektif', 'pemilik_user_id')) {
                $table->foreignId('pemilik_user_id')->nullable()->after('status_kepemilikan')
                    ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('data_aset_kolektif', 'nama_pemilik')) {
                $table->string('nama_pemilik', 150)->nullable()->after('pemilik_user_id');
            }
            if (!Schema::hasColumn('data_aset_kolektif', 'kontak_pemilik')) {
                $table->string('kontak_pemilik', 50)->nullable()->after('nama_pemilik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('data_aset_kolektif', function (Blueprint $table) {
            if (Schema::hasColumn('data_aset_kolektif', 'pemilik_user_id')) {
                $table->dropForeign(['pemilik_user_id']);
                $table->dropColumn('pemilik_user_id');
            }
            if (Schema::hasColumn('data_aset_kolektif', 'kontak_pemilik')) {
                $table->dropColumn('kontak_pemilik');
            }
            if (Schema::hasColumn('data_aset_kolektif', 'nama_pemilik')) {
                $table->dropColumn('nama_pemilik');
            }
            if (Schema::hasColumn('data_aset_kolektif', 'status_kepemilikan')) {
                $table->dropIndex(['status_kepemilikan']);
                $table->dropColumn('status_kepemilikan');
            }
        });
    }
};
