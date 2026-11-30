<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table): void {
            $table->unsignedBigInteger('kode_anggaran_id')->nullable()->change();
            $table->enum('status', [
                'draft',
                'menunggu_tu',
                'diajukan',
                'menunggu_kadiv',
                'diketahui_kadiv',
                'disetujui_keuangan',
                'dicairkan',
                'selesai',
                'perlu_perbaikan',
                'ditolak',
                'dibatalkan',
            ])->default('draft')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table): void {
            $table->unsignedBigInteger('kode_anggaran_id')->nullable(false)->change();
            $table->enum('status', [
                'draft',
                'diajukan',
                'diketahui_kadiv',
                'disetujui_keuangan',
                'dicairkan',
                'selesai',
                'perlu_perbaikan',
                'ditolak',
                'dibatalkan',
            ])->default('draft')->change();
        });
    }
};
