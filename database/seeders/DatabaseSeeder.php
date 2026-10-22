<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DemoSeeder::class,
            // Dijalankan terakhir supaya akun dokter/pasien yang sudah ada
            // (firstOrCreate tidak menimpa) tetap punya password seragam.
            SeragamkanPasswordSeeder::class,
        ]);
    }
}
