<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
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

    public function test_guest_cannot_access_profile(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_profile_page_renders_for_all_roles(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $this->actingAs($this->user($role))
                ->get(route('profile.edit'))
                ->assertStatus(200)
                ->assertSee('Ganti Password');
        }
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->user('pasien');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Password berhasil diganti.');

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
    }

    public function test_wrong_old_password_is_rejected(): void
    {
        $user = $this->user('admin');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'salah',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_min_8_characters(): void
    {
        $user = $this->user('dokter');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_confirmation_must_match(): void
    {
        $user = $this->user('pasien');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'newsecret123',
                'password_confirmation' => 'different123',
            ])
            ->assertSessionHasErrors('password_confirmation');
    }

    public function test_new_password_must_differ_from_old(): void
    {
        $user = $this->user('pasien');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }
}
