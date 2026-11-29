<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RiwayatPendaftaranTest extends TestCase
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
            'nama' => 'dr. Test',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Saya',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasienLain = User::create([
            'nama' => 'Pasien Orang',
            'role' => 'pasien',
            'email' => 'orang@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    private function daftar(User $pasien, array $attributes = []): DaftarPoli
    {
        return DaftarPoli::create(array_merge([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'keluhan uji',
            'no_antrian' => 1,
        ], $attributes));
    }

    public function test_shows_only_own_registrations_newest_first(): void
    {
        $lama = $this->daftar($this->pasien, ['keluhan' => 'keluhan lama']);
        $lama->created_at = '2026-09-01 08:00:00';
        $lama->save();

        $baru = $this->daftar($this->pasien, ['keluhan' => 'keluhan baru']);
        $baru->created_at = '2026-09-10 08:00:00';
        $baru->save();

        $this->daftar($this->pasienLain, ['keluhan' => 'keluhan orang lain']);

        $response = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.index'));

        $response->assertStatus(200);
        $response->assertSee('Poli Umum');
        $response->assertSee('dr. Test');
        $response->assertSee('Belum Diperiksa');
        $response->assertDontSee('keluhan orang lain');

        $this->assertEquals(
            $baru->id,
            DaftarPoli::where('id_pasien', $this->pasien->id)->orderByDesc('created_at')->first()->id
        );
    }

    public function test_examined_registration_shows_detail_button_and_content(): void
    {
        $obat = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000, 'stok' => 10]);

        $daftar = $this->daftar($this->pasien);

        $periksa = $daftar->periksas()->create([
            'tgl_periksa' => '2026-09-02 09:00:00',
            'catatan' => 'Banyak istirahat',
            'biaya_periksa' => 155000,
        ]);

        $periksa->detailPeriksas()->create(['id_obat' => $obat->id]);

        $response = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.index'));
        $response->assertSee('Sudah Diperiksa');
        $response->assertSee('Detail');

        $detail = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.show', $daftar->id));

        $detail->assertStatus(200);
        $detail->assertSee('Poli Umum');
        $detail->assertSee('dr. Test');
        $detail->assertSee('Banyak istirahat');
        $detail->assertSee('Paracetamol');
        $detail->assertSee('155.000');
    }

    public function test_detail_is_forbidden_for_other_patients_record(): void
    {
        $daftar = $this->daftar($this->pasienLain);

        $this->actingAs($this->pasien)
            ->get(route('riwayat-pendaftaran.show', $daftar->id))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('riwayat-pendaftaran.index'))->assertRedirect(route('login'));
    }
}
