<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sidebar harus menampilkan menu sesuai role user yang login, termasuk di
 * halaman bersama seperti /profile (bukan berdasarkan prefix URL).
 */
class SidebarRoleMenuTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'nama' => ucfirst($role).' Test',
            'role' => $role,
            'email' => $role.'@test.local',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_menu_tampil_di_halaman_profile(): void
    {
        $response = $this->actingAs($this->user('admin'))->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Menu Admin');
        $response->assertSee('Manajemen Poli');
        $response->assertDontSee('Menu Dokter');
        $response->assertDontSee('Menu Pasien');
    }

    public function test_dokter_menu_tampil_di_halaman_profile(): void
    {
        $response = $this->actingAs($this->user('dokter'))->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Menu Dokter');
        $response->assertSee('Jadwal Periksa');
        $response->assertSee('Riwayat Pasien');
        $response->assertDontSee('Menu Admin');
        $response->assertDontSee('Menu Pasien');
    }

    public function test_pasien_menu_tampil_di_halaman_profile(): void
    {
        $response = $this->actingAs($this->user('pasien'))->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Menu Pasien');
        $response->assertSee('Riwayat Pendaftaran');
        $response->assertDontSee('Menu Admin');
        $response->assertDontSee('Menu Dokter');
    }

    public function test_badge_role_tampil_di_halaman_profile(): void
    {
        $response = $this->actingAs($this->user('dokter'))->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Dokter');
    }

    public function test_menu_tetap_tampil_saat_membuka_dashboard_role(): void
    {
        $response = $this->actingAs($this->user('pasien'))->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Menu Pasien');
    }
}
