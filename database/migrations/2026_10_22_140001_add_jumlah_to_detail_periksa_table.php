<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jumlah obat per baris resep.
 *
 * Sebelumnya satu baris detail_periksa hanya mencatat obat apa yang diresepkan,
 * tanpa berapa banyak. Dokter perlu menyebut jumlah (mis. Paracetamol 3 tablet),
 * dan total biaya harus mengikuti harga x jumlah.
 *
 * Default 1 supaya baris lama tetap bermakna: satu resep = satu unit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_periksa', function (Blueprint $table) {
            $table->unsignedInteger('jumlah')->default(1)->after('id_obat');
        });
    }

    public function down(): void
    {
        Schema::table('detail_periksa', function (Blueprint $table) {
            $table->dropColumn('jumlah');
        });
    }
};
