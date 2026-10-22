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
 * C1 — pemeriksaan hanya boleh disimpan oleh dokter pemilik jadwal.
 *
 * Sebelum perbaikan, store() menerima id_daftar_poli apa adanya sehingga
 * dokter A dapat menyimpan pemeriksaan atas pendaftaran milik dokter B.
 */
class PeriksaPasienScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $dokterA;

    private User $dokterB;

    private User $pasien;

    private JadwalPeriksa $jadwalB;

    private DaftarPoli $daftarPoliB;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokterA = User::create([
            'nama' => 'dr. A',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter.a@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->dokterB = User::create([
            'nama' => 'dr. B',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter.b@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->jadwalB = JadwalPeriksa::create([
            'id_dokter' => $this->dokterB->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->daftarPoliB = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwalB->id,
            'keluhan' => 'Demam',
            'no_antrian' => 1,
        ]);
    }

    public function test_store_rejects_registration_owned_by_another_doctor(): void
    {
        $response = $this->actingAs($this->dokterA)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $this->daftarPoliB->id,
            'obat_json' => json_encode([]),
            'biaya_periksa' => 0,
            'catatan' => 'Percobaan lintas dokter',
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Periksa::count(), 'Tidak boleh ada baris periksa yang terbentuk.');
    }

    public function test_store_rejects_missing_registration(): void
    {
        $response = $this->actingAs($this->dokterA)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => 999999,
            'obat_json' => json_encode([]),
            'biaya_periksa' => 0,
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Periksa::count());
    }

    public function test_store_requires_id_daftar_poli(): void
    {
        $response = $this->actingAs($this->dokterA)->post(route('periksa-pasien.store'), [
            'obat_json' => json_encode([]),
            'biaya_periksa' => 0,
        ]);

        $response->assertSessionHasErrors('id_daftar_poli');
        $this->assertSame(0, Periksa::count());
    }

    public function test_store_accepts_registration_owned_by_the_logged_in_doctor(): void
    {
        $jadwalA = JadwalPeriksa::create([
            'id_dokter' => $this->dokterA->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftarPoliA = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwalA->id,
            'keluhan' => 'Batuk',
            'no_antrian' => 1,
        ]);

        $response = $this->actingAs($this->dokterA)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $daftarPoliA->id,
            'obat_json' => json_encode([]),
            'biaya_periksa' => 0,
            'catatan' => 'Pemeriksaan sah',
        ]);

        $response->assertRedirect(route('periksa-pasien.index'));
        $this->assertSame(1, Periksa::count());
        $this->assertDatabaseHas('periksa', ['id_daftar_poli' => $daftarPoliA->id]);
    }

    public function test_create_page_rejects_registration_owned_by_another_doctor(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->get(route('periksa-pasien.create', $this->daftarPoliB->id));

        $response->assertNotFound();
    }
}
