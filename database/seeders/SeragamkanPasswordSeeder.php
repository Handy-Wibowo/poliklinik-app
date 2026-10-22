<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Menyeragamkan password seluruh akun dokter dan pasien.
 *
 * Aturan yang dipakai saat demo dan presentasi:
 *   - setiap akun ber-role dokter  -> password "dokter"
 *   - setiap akun ber-role pasien  -> password "pasien"
 *
 * Akun admin tidak disentuh. Seeder ini idempotent: menjalankannya berkali-kali
 * menghasilkan keadaan yang sama, dan password selalu di-hash lewat model
 * (cast "hashed"), bukan disimpan sebagai teks biasa.
 *
 * Catatan: password ditulis sebagai teks biasa lalu di-hash oleh cast pada
 * model User, sehingga tidak terjadi hash ganda.
 */
class SeragamkanPasswordSeeder extends Seeder
{
    private const PASSWORD_PER_ROLE = [
        'dokter' => 'dokter',
        'pasien' => 'pasien',
    ];

    public function run(): void
    {
        foreach (self::PASSWORD_PER_ROLE as $role => $password) {
            $jumlah = 0;

            User::where('role', $role)->orderBy('id')->each(
                function (User $user) use ($password, &$jumlah) {
                    $user->password = Hash::make($password);
                    $user->save();
                    $jumlah++;
                }
            );

            $this->command?->info("Role {$role}: {$jumlah} akun disetel ke password \"{$password}\".");
        }
    }
}
