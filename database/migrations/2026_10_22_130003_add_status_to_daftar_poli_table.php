<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan status antrian pada tabel daftar_poli. Alur status:
     * menunggu -> diperiksa (dokter menyimpan hasil periksa) -> selesai
     * (admin memverifikasi pembayaran).
     */
    public function up(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'diperiksa', 'selesai'])
                ->default('menunggu')
                ->after('no_antrian');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
