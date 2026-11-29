<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * id_pasien selalu diambil dari session, bukan dari input request,
 * supaya pasien tidak bisa mendaftar atas nama akun lain.
 */
class PasienDaftarPoliTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;

    private User $pasienLain;

    private JadwalPeriksa $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $dokter = User::create([
            'nama' => 'dr. Uji',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasienLain = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'email' => 'lain@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    public function test_registrasi_tercatat_untuk_pasien_yang_login(): void
    {
        $response = $this->actingAs($this->pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'sakit kepala',
        ]);

        $response->assertRedirect();

        $daftar = DaftarPoli::first();

        $this->assertNotNull($daftar);
        $this->assertSame($this->pasien->id, $daftar->id_pasien);
        $this->assertSame(1, $daftar->no_antrian);
    }

    public function test_id_pasien_dari_request_diabaikan(): void
    {
        $this->actingAs($this->pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'sakit kepala',
            'id_pasien' => $this->pasienLain->id,
        ]);

        $daftar = DaftarPoli::first();

        $this->assertNotNull($daftar);
        $this->assertSame($this->pasien->id, $daftar->id_pasien);
        $this->assertSame(0, DaftarPoli::where('id_pasien', $this->pasienLain->id)->count());
    }

    public function test_halaman_daftar_tidak_mengirim_id_pasien(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertDontSee('name="id_pasien"', false);
    }

    public function test_guest_tidak_bisa_mendaftar(): void
    {
        $response = $this->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertSame(0, DaftarPoli::count());
    }

    public function test_nomor_antrian_berikutnya(): void
    {
        $this->actingAs($this->pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
        ]);

        $this->actingAs($this->pasienLain)->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
        ]);

        $this->assertSame([1, 2], DaftarPoli::orderBy('id')->pluck('no_antrian')->all());
    }

    public function test_keluhan_kosong_tetap_terimpan(): void
    {
        $response = $this->actingAs($this->pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => 1,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $daftar = DaftarPoli::first();

        $this->assertNotNull($daftar);
        $this->assertNotNull($daftar->keluhan);
    }
}
