<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan status pembayaran pada tabel periksa. Alur status:
     * belum -> menunggu (pasien unggah bukti) -> lunas (admin verifikasi).
     */
    public function up(): void
    {
        Schema::table('periksa', function (Blueprint $table) {
            $table->enum('status_pembayaran', ['belum', 'menunggu', 'lunas'])
                ->default('belum')
                ->after('biaya_periksa');
            $table->string('bukti_pembayaran')->nullable()->after('status_pembayaran');
            $table->timestamp('diverifikasi_pada')->nullable()->after('bukti_pembayaran');
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->after('diverifikasi_pada')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('periksa', function (Blueprint $table) {
            $table->dropForeign(['diverifikasi_oleh']);
            $table->dropColumn([
                'status_pembayaran',
                'bukti_pembayaran',
                'diverifikasi_pada',
                'diverifikasi_oleh',
            ]);
        });
    }
};
