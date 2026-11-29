<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menghapus akun dokter/pasien tidak boleh ikut menghapus data klinis
 * karena seluruh foreign key memakai ON DELETE CASCADE.
 */
class AdminUserDeleteGuardTest extends TestCase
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

    private function dokter(string $email = 'dokter@test.local'): User
    {
        return User::create([
            'nama' => 'dr. Uji',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    private function pasien(string $email = 'pasien@test.local'): User
    {
        return User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_dokter_with_jadwal_cannot_be_deleted(): void
    {
        $dokter = $this->dokter();

        JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('dokter.destroy', $dokter->id));

        $response->assertRedirect(route('dokter.index'));
        $response->assertSessionHas('error');

        $this->assertNotNull(User::find($dokter->id));
        $this->assertSame(1, JadwalPeriksa::where('id_dokter', $dokter->id)->count());
    }

    public function test_dokter_without_clinical_data_can_be_deleted(): void
    {
        $dokter = $this->dokter();

        $response = $this->actingAs($this->admin)->delete(route('dokter.destroy', $dokter->id));

        $response->assertRedirect(route('dokter.index'));
        $response->assertSessionHas('success');

        $this->assertNull(User::find($dokter->id));
    }

    public function test_pasien_with_pendaftaran_cannot_be_deleted(): void
    {
        $dokter = $this->dokter();
        $pasien = $this->pasien();

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'sakit kepala',
            'no_antrian' => 1,
        ]);

        Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Istirahat',
            'biaya_periksa' => 150000,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('pasien.destroy', $pasien->id));

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHas('error');

        $this->assertNotNull(User::find($pasien->id));
        $this->assertSame(1, DaftarPoli::where('id_pasien', $pasien->id)->count());
        $this->assertSame(1, Periksa::where('id_daftar_poli', $daftar->id)->count());
    }

    public function test_pasien_without_pendaftaran_can_be_deleted(): void
    {
        $pasien = $this->pasien();

        $response = $this->actingAs($this->admin)->delete(route('pasien.destroy', $pasien->id));

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHas('success');

        $this->assertNull(User::find($pasien->id));
    }
}
