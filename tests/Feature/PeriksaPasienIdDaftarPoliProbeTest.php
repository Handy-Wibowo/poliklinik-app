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
 * Uji karakterisasi (bukan uji harapan): mendokumentasikan perilaku store()
 * saat ini untuk id_daftar_poli, yang tidak divalidasi controller.
 * File ini sengaja tidak mengunci perilaku sebagai "benar".
 */
class PeriksaPasienIdDaftarPoliProbeTest extends TestCase
{
    use RefreshDatabase;

    private User $dokterA;

    private User $dokterB;

    private DaftarPoli $daftarMilikB;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokterA = User::create([
            'nama' => 'dr. A',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'a@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->dokterB = User::create([
            'nama' => 'dr. B',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'b@test.local',
            'password' => Hash::make('password'),
        ]);

        $pasien = User::create([
            'nama' => 'Pasien',
            'role' => 'pasien',
            'email' => 'p@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwalB = JadwalPeriksa::create([
            'id_dokter' => $this->dokterB->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->daftarMilikB = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwalB->id,
            'keluhan' => 'milik dokter B',
            'no_antrian' => 1,
        ]);
    }

    public function test_probe_missing_id_daftar_poli(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->post('/dokter/periksa-pasien', [
                'obat_json' => '[]',
                'biaya_periksa' => 0,
            ]);

        fwrite(STDERR, "\n[PROBE missing] status=".$response->getStatusCode()
            .' periksa_count='.Periksa::count()."\n");

        $this->assertTrue(true);
    }

    public function test_probe_other_doctors_daftar_poli(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->post('/dokter/periksa-pasien', [
                'id_daftar_poli' => $this->daftarMilikB->id,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
            ]);

        $periksa = Periksa::first();

        fwrite(STDERR, "\n[PROBE foreign] status=".$response->getStatusCode()
            .' periksa_created='.($periksa ? 'yes daftar_poli='.$periksa->id_daftar_poli : 'no')
            .' target_milik_dokterB='.$this->daftarMilikB->id."\n");

        $this->assertTrue(true);
    }

    public function test_probe_nonexistent_id_daftar_poli(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->post('/dokter/periksa-pasien', [
                'id_daftar_poli' => 99999,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
            ]);

        fwrite(STDERR, "\n[PROBE nonexistent] status=".$response->getStatusCode()
            .' periksa_count='.Periksa::count()."\n");

        $this->assertTrue(true);
    }
}
