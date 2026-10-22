<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SeragamkanPasswordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Seluruh akun dokter memakai password "dokter" dan seluruh akun pasien
 * memakai password "pasien"; akun admin tidak disentuh.
 */
class SeragamkanPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $role, string $email, string $password): User
    {
        return User::create([
            'nama' => ucfirst($role).' Uji',
            'role' => $role,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    public function test_all_doctor_and_patient_passwords_are_uniform_per_role(): void
    {
        $dokterA = $this->akun('dokter', 'dokter.a@uji.test', '12345678');
        $dokterB = $this->akun('dokter', 'dokter.b@uji.test', 'rahasia-lain');
        $pasienA = $this->akun('pasien', 'pasien.a@uji.test', '12345678');
        $pasienB = $this->akun('pasien', 'pasien.b@uji.test', 'rahasia-lain');

        $this->seed(SeragamkanPasswordSeeder::class);

        foreach ([$dokterA, $dokterB] as $dokter) {
            $this->assertTrue(Hash::check('dokter', $dokter->fresh()->password));
            $this->assertFalse(Hash::check('12345678', $dokter->fresh()->password));
        }

        foreach ([$pasienA, $pasienB] as $pasien) {
            $this->assertTrue(Hash::check('pasien', $pasien->fresh()->password));
            $this->assertFalse(Hash::check('rahasia-lain', $pasien->fresh()->password));
        }
    }

    public function test_admin_password_is_not_touched(): void
    {
        $admin = $this->akun('admin', 'admin@uji.test', 'admin-rahasia');

        $this->seed(SeragamkanPasswordSeeder::class);

        $this->assertTrue(Hash::check('admin-rahasia', $admin->fresh()->password));
        $this->assertFalse(Hash::check('dokter', $admin->fresh()->password));
        $this->assertFalse(Hash::check('pasien', $admin->fresh()->password));
    }

    public function test_passwords_are_stored_hashed_not_plaintext(): void
    {
        $dokter = $this->akun('dokter', 'dokter.c@uji.test', '12345678');
        $pasien = $this->akun('pasien', 'pasien.c@uji.test', '12345678');

        $this->seed(SeragamkanPasswordSeeder::class);

        $this->assertNotSame('dokter', $dokter->fresh()->password);
        $this->assertNotSame('pasien', $pasien->fresh()->password);
        $this->assertTrue(Hash::isHashed($dokter->fresh()->password));
        $this->assertTrue(Hash::isHashed($pasien->fresh()->password));
    }

    public function test_running_twice_gives_the_same_result(): void
    {
        $dokter = $this->akun('dokter', 'dokter.d@uji.test', '12345678');

        $this->seed(SeragamkanPasswordSeeder::class);
        $this->seed(SeragamkanPasswordSeeder::class);

        $this->assertTrue(Hash::check('dokter', $dokter->fresh()->password));
        $this->assertSame(1, User::where('role', 'dokter')->count());
    }

    /**
     * Akun yang diseragamkan benar-benar bisa login lewat halaman login.
     */
    public function test_uniformed_account_can_log_in(): void
    {
        $dokter = $this->akun('dokter', 'dokter.login@uji.test', '12345678');

        $this->seed(SeragamkanPasswordSeeder::class);

        $this->post(route('login'), [
            'email' => $dokter->email,
            'password' => 'dokter',
        ])->assertRedirect(route('dokter.dashboard'));

        $this->assertAuthenticatedAs($dokter->fresh());
    }
}
