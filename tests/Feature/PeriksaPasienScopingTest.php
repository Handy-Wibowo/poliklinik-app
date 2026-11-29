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
 * Dokter hanya boleh memeriksa pasien yang terdaftar pada jadwalnya sendiri.
 */
class PeriksaPasienScopingTest extends TestCase
{
    use RefreshDatabase;

    private User $dokter;

    private User $dokterLain;

    private User $pasien;

    private DaftarPoli $daftarMilikDokter;

    private DaftarPoli $daftarMilikDokterLain;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokter = User::create([
            'nama' => 'dr. Satu',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter1@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->dokterLain = User::create([
            'nama' => 'dr. Dua',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter2@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $jadwalLain = JadwalPeriksa::create([
            'id_dokter' => $this->dokterLain->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '17:00:00',
        ]);

        $this->daftarMilikDokter = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'keluhan saya',
            'no_antrian' => 1,
        ]);

        $this->daftarMilikDokterLain = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwalLain->id,
            'keluhan' => 'keluhan dokter lain',
            'no_antrian' => 1,
        ]);
    }

    public function test_dokter_boleh_membuka_pasien_miliknya(): void
    {
        $response = $this->actingAs($this->dokter)
            ->get(route('periksa-pasien.create', $this->daftarMilikDokter->id));

        $response->assertOk();
        $response->assertSee('Periksa Pasien');
    }

    public function test_dokter_tidak_bisa_membuka_pasien_dokter_lain(): void
    {
        $response = $this->actingAs($this->dokter)
            ->get(route('periksa-pasien.create', $this->daftarMilikDokterLain->id));

        $response->assertNotFound();
    }

    public function test_dokter_tidak_bisa_menyimpan_periksa_untuk_pasien_dokter_lain(): void
    {
        $response = $this->actingAs($this->dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $this->daftarMilikDokterLain->id,
            'obat_json' => '[]',
            'biaya_periksa' => 0,
            'catatan' => '不该 bisa',
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Periksa::count());
    }

    public function test_dokter_tidak_bisa_menyimpan_dengan_id_daftar_poli_asing(): void
    {
        $response = $this->actingAs($this->dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => 999999,
            'obat_json' => '[]',
            'biaya_periksa' => 0,
        ]);

        $response->assertSessionHasErrors('id_daftar_poli');
        $this->assertSame(0, Periksa::count());
    }

    public function test_dokter_boleh_menyimpan_periksa_untuk_pasien_miliknya(): void
    {
        $response = $this->actingAs($this->dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $this->daftarMilikDokter->id,
            'obat_json' => '[]',
            'biaya_periksa' => 0,
            'catatan' => 'Istirahat',
        ]);

        $response->assertRedirect(route('periksa-pasien.index'));

        $this->assertSame(1, Periksa::count());
        $this->assertSame($this->daftarMilikDokter->id, Periksa::first()->id_daftar_poli);
    }
}
