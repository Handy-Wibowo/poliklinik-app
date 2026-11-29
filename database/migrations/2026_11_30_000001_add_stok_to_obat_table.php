<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aman untuk database yang sudah punya kolom stok (mis. hasil restore dump).
        if (! Schema::hasColumn('obat', 'stok')) {
            Schema::table('obat', function (Blueprint $table) {
                $table->integer('stok')->default(0)->after('harga');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('obat', 'stok')) {
            Schema::table('obat', function (Blueprint $table) {
                $table->dropColumn('stok');
            });
        }
    }
};
