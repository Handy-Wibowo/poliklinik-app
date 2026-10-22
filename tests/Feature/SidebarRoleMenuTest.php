<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regresi: menu sidebar ditentukan oleh PERAN pengguna, bukan oleh prefiks URL.
 *
 * Bug sebelumnya: halaman /profile dan /notifikasi tidak diawali 'admin',
 * 'dokter', atau 'pasien', sehingga semua menu peran hilang dan hanya
 * Profil/Notifikasi yang tersisa.
 */
class SidebarRoleMenuTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role): User
    {
        $poli = Poli::firstOrCreate(['nama_poli' => 'Poli Umum'], ['keterangan' => null]);

        return User::create([
            'nama' => ucfirst($role).' Uji',
            'role' => $role,
            'id_poli' => $role === 'admin' ? null : $poli->id,
            'email' => $role.'@sidebar.test',
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * Halaman di luar prefiks peran: tempat bug ini muncul.
     */
    public function test_admin_keeps_admin_menu_on_profile_and_notifikasi(): void
    {
        $admin = $this->buatUser('admin');

        foreach ([route('profile.edit'), route('notifikasi.index')] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('Menu Admin', $html, "Menu Admin hilang di {$url}");
            $this->assertStringContainsString(route('obat.index'), $html, "Manajemen Obat hilang di {$url}");
            $this->assertStringContainsString(route('admin.pembayaran.index'), $html, "Verifikasi Pembayaran hilang di {$url}");
        }
    }

    public function test_dokter_keeps_dokter_menu_on_profile_and_notifikasi(): void
    {
        $dokter = $this->buatUser('dokter');

        foreach ([route('profile.edit'), route('notifikasi.index')] as $url) {
            $html = $this->actingAs($dokter)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('Menu Dokter', $html, "Menu Dokter hilang di {$url}");
            $this->assertStringContainsString(route('jadwal-periksa.index'), $html, "Jadwal Periksa hilang di {$url}");
        }
    }

    public function test_pasien_keeps_pasien_menu_on_profile_and_notifikasi(): void
    {
        $pasien = $this->buatUser('pasien');

        foreach ([route('profile.edit'), route('notifikasi.index')] as $url) {
            $html = $this->actingAs($pasien)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('Menu Pasien', $html, "Menu Pasien hilang di {$url}");
            $this->assertStringContainsString(route('pembayaran.index'), $html, "Pembayaran hilang di {$url}");
        }
    }

    public function test_role_badge_renders_on_shared_pages(): void
    {
        $cases = [
            'admin' => 'Admin',
            'dokter' => 'Dokter',
            'pasien' => 'Pasien',
        ];

        foreach ($cases as $role => $label) {
            $user = $this->buatUser($role);

            $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();

            $this->assertStringContainsString($label, $html, "Badge peran {$label} hilang di /profile");
        }
    }

    /**
     * Menu peran lain tidak boleh bocor ke pengguna ini.
     */
    public function test_only_the_logged_in_role_menu_is_rendered(): void
    {
        $admin = $this->buatUser('admin');

        $html = $this->actingAs($admin)->get(route('profile.edit'))->assertOk()->getContent();

        $this->assertStringContainsString('Menu Admin', $html);
        $this->assertStringNotContainsString('Menu Dokter', $html);
        $this->assertStringNotContainsString('Menu Pasien', $html);
    }

    /**
     * Halaman di dalam prefiks peran tetap benar (tidak ada regresi).
     */
    public function test_role_menu_still_renders_on_role_dashboard(): void
    {
        $admin = $this->buatUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Menu Admin');
    }
}
