<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_owner_approvals', function (Blueprint $table) {
            $table->id();
            $table->string('approvable_type', 120);
            $table->unsignedBigInteger('approvable_id');
            $table->foreignId('data_aset_kolektif_id')
                ->constrained('data_aset_kolektif')
                ->cascadeOnDelete();
            $table->foreignId('pemilik_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_pemilik', 150)->nullable();
            $table->string('kontak_pemilik', 50)->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->boolean('is_offline_confirmation')->default(false);
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('bukti_izin_path', 255)->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id'], 'toa_approvable_idx');
            $table->index(['pemilik_user_id', 'status'], 'toa_pemilik_status_idx');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_owner_approvals');
    }
};
