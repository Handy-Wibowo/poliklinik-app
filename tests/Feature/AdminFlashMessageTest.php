<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Flash message harus memakai key 'success'/'error' yang dibaca layout.
 * Key 'message' tidak dirender layout sehingga pesan tidak pernah tampil.
 */
class AdminFlashMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Poli $poli;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->admin = User::create([
            'nama' => 'Admin Test',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_creating_dokter_sets_success_flash(): void
    {
        $response = $this->actingAs($this->admin)->post(route('dokter.store'), [
            'nama' => 'dr. Baru',
            'alamat' => 'Jl. Uji',
            'no_ktp' => '1234567890123456',
            'no_hp' => '08123456789',
            'id_poli' => (string) $this->poli->id,
            'email' => 'doktermin@test.local',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dokter.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');
    }

    public function test_updating_dokter_sets_success_flash(): void
    {
        $dokter = User::create([
            'nama' => 'dr. Lama',
            'role' => 'dokter',
            'id_poli' => (string) $this->poli->id,
            'email' => 'dokterlama@test.local',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($this->admin)->put(route('dokter.update', $dokter->id), [
            'nama' => 'dr. Baru',
            'alamat' => 'Jl. Uji',
            'no_ktp' => '1234567890123456',
            'no_hp' => '08123456789',
            'id_poli' => (string) $this->poli->id,
            'email' => 'dokterlama@test.local',
            'password' => '',
        ]);

        $response->assertRedirect(route('dokter.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');
    }

    public function test_deleting_dokter_sets_success_flash(): void
    {
        $dokter = User::create([
            'nama' => 'dr. Hapus',
            'role' => 'dokter',
            'id_poli' => (string) $this->poli->id,
            'email' => 'dokterhapus@test.local',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($this->admin)->delete(route('dokter.destroy', $dokter->id));

        $response->assertRedirect(route('dokter.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');
    }

    public function test_pasien_crud_sets_success_flash(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pasien.store'), [
            'nama' => 'Pasien Baru',
            'alamat' => 'Jl. Uji',
            'no_ktp' => '6543210987654321',
            'no_hp' => '08987654321',
            'email' => 'pasienbaru@test.local',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');

        $pasien = User::where('email', 'pasienbaru@test.local')->first();

        $response = $this->actingAs($this->admin)->put(route('pasien.update', $pasien->id), [
            'nama' => 'Pasien Baru',
            'alamat' => 'Jl. Uji 2',
            'no_ktp' => '6543210987654321',
            'no_hp' => '08987654321',
            'email' => 'pasienbaru@test.local',
            'password' => '',
        ]);

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');

        $response = $this->actingAs($this->admin)->delete(route('pasien.destroy', $pasien->id));

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('message');
    }

    public function test_flash_message_is_visible_on_the_page(): void
    {
        $this->actingAs($this->admin)
            ->post(route('dokter.store'), [
                'nama' => 'dr. Tampil',
                'alamat' => 'Jl. Uji',
                'no_ktp' => '1111111111111111',
                'no_hp' => '08123456789',
                'id_poli' => (string) $this->poli->id,
                'email' => 'doktertampil@test.local',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('dokter.index'));

        $response = $this->actingAs($this->admin)->get(route('dokter.index'));

        $response->assertOk();
        $response->assertSee('Data Dokter Berhasil di tambahkan');
    }
}
