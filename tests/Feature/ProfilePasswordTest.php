<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * C4 — ganti password untuk semua role, dengan validasi di server.
 */
class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role = 'admin', string $password = 'passwordlama'): User
    {
        $poli = Poli::firstOrCreate(['nama_poli' => 'Poli Umum'], ['keterangan' => null]);

        return User::create([
            'nama' => 'Pengguna Uji',
            'role' => $role,
            'id_poli' => $role === 'admin' ? null : $poli->id,
            'email' => $role.'@test.local',
            'password' => Hash::make($password),
        ]);
    }

    public function test_admin_can_open_profile_page(): void
    {
        $this->actingAs($this->buatUser('admin'))
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ganti Password');
    }

    public function test_dokter_can_open_profile_page(): void
    {
        $this->actingAs($this->buatUser('dokter'))
            ->get(route('profile.edit'))
            ->assertOk();
    }

    public function test_pasien_can_open_profile_page(): void
    {
        $this->actingAs($this->buatUser('pasien'))
            ->get(route('profile.edit'))
            ->assertOk();
    }

    public function test_guest_cannot_open_profile_page(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_password_change_succeeds_and_is_hashed(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'current_password' => 'passwordlama',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success');

        $segar = $user->fresh();
        $this->assertTrue(Hash::check('passwordbaru123', $segar->password), 'Password baru harus lolos Hash::check.');
        $this->assertFalse(Hash::check('passwordlama', $segar->password), 'Password lama tidak boleh berlaku lagi.');
        $this->assertNotSame('passwordbaru123', $segar->password, 'Password tidak boleh tersimpan sebagai plaintext.');
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'current_password' => 'salahsekali',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password), 'Password lama harus tetap berlaku.');
    }

    public function test_new_password_shorter_than_eight_is_rejected(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'current_password' => 'passwordlama',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_confirmation_mismatch_is_rejected(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'current_password' => 'passwordlama',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbeda123',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_old(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'current_password' => 'passwordlama',
            'password' => 'passwordlama',
            'password_confirmation' => 'passwordlama',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_current_password_is_required(): void
    {
        $user = $this->buatUser('admin', 'passwordlama');

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertSessionHasErrors('current_password');
    }

    public function test_user_only_changes_their_own_password(): void
    {
        $userA = $this->buatUser('dokter', 'passwordlama');

        $poli = Poli::first();
        $userB = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'id_poli' => $poli->id,
            'email' => 'pasien.lain@test.local',
            'password' => Hash::make('passwordlain'),
        ]);

        $this->actingAs($userA)->put(route('profile.update'), [
            'current_password' => 'passwordlama',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('passwordlain', $userB->fresh()->password), 'Password pengguna lain tidak boleh ikut berubah.');
    }

    public function test_sidebar_shows_profile_menu(): void
    {
        $this->actingAs($this->buatUser('pasien'))
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil');
    }
}
