<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * C2 — header menampilkan nama dari kolom `nama`, dan layout menerima
 * flash `message`/`type` di samping `success`/`error`.
 */
class HeaderNamaTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, string $nama, string $email): User
    {
        $poli = Poli::firstOrCreate(['nama_poli' => 'Poli Umum'], ['keterangan' => null]);

        return User::create([
            'nama' => $nama,
            'role' => $role,
            'id_poli' => $role === 'admin' ? null : $poli->id,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_header_shows_nama_column_not_name(): void
    {
        $user = $this->buatUser('admin', 'Siti Rahmawati', 'admin@test.local');

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Siti Rahmawati');
        $response->assertDontSee('Pengguna');
    }

    public function test_header_shows_initial_from_nama(): void
    {
        $user = $this->buatUser('admin', 'Budi', 'budi@test.local');

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        // Avatar memakai huruf pertama dari nama (bukan 'U' dari kolom name yang tidak ada).
        $this->assertMatchesRegularExpression(
            '/text-sm font-semibold leading-none">\s*B\s*<\/span>/',
            $response->getContent()
        );
    }

    public function test_layout_renders_success_flash(): void
    {
        $user = $this->buatUser('admin', 'Admin Uji', 'admin2@test.local');

        $response = $this->actingAs($user)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Data berhasil disimpan.');
    }

    public function test_layout_renders_message_and_type_flash(): void
    {
        $user = $this->buatUser('admin', 'Admin Uji', 'admin3@test.local');

        $response = $this->actingAs($user)
            ->withSession(['message' => 'Berhasil Mendaftar ke Poli', 'type' => 'success'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Berhasil Mendaftar ke Poli');
    }

    public function test_layout_renders_error_flash(): void
    {
        $user = $this->buatUser('admin', 'Admin Uji', 'admin4@test.local');

        $response = $this->actingAs($user)
            ->withSession(['error' => 'Terjadi kesalahan.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Terjadi kesalahan.');
    }
}
