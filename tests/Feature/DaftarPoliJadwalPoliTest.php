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
 * Pendaftaran poli: jadwal yang bisa dipilih hanya milik dokter di poli itu.
 *
 * Lapisan UI menyaring lewat data-poli + JavaScript, tetapi server tetap
 * menolak pasangan poli/jadwal yang tidak cocok.
 */
class DaftarPoliJadwalPoliTest extends TestCase
{
    use RefreshDatabase;

    private Poli $poliA;

    private Poli $poliB;

    private JadwalPeriksa $jadwalA;

    private JadwalPeriksa $jadwalB;

    private User $pasien;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poliA = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);
        $this->poliB = Poli::create(['nama_poli' => 'Poli Gigi', 'keterangan' => null]);

        $dokterA = User::create([
            'nama' => 'dr. Ayu',
            'role' => 'dokter',
            'id_poli' => $this->poliA->id,
            'email' => 'dokter.a@jadwal.test',
            'password' => Hash::make('password'),
        ]);

        $dokterB = User::create([
            'nama' => 'drg. Budi',
            'role' => 'dokter',
            'id_poli' => $this->poliB->id,
            'email' => 'dokter.b@jadwal.test',
            'password' => Hash::make('password'),
        ]);

        $this->jadwalA = JadwalPeriksa::create([
            'id_dokter' => $dokterA->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->jadwalB = JadwalPeriksa::create([
            'id_dokter' => $dokterB->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'no_rm' => '202610-777',
            'email' => 'pasien@jadwal.test',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_form_tags_each_schedule_with_its_poli(): void
    {
        $html = $this->actingAs($this->pasien)
            ->get(route('pasien.daftar'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-poli="'.$this->poliA->id.'"', $html);
        $this->assertStringContainsString('data-poli="'.$this->poliB->id.'"', $html);
        $this->assertStringContainsString('id="pilihPoli"', $html);
        $this->assertStringContainsString('id="pilihJadwal"', $html);
    }

    public function test_matching_poli_and_schedule_is_accepted(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poliA->id,
                'id_jadwal' => $this->jadwalA->id,
                'keluhan' => 'Demam',
            ]);

        $this->assertDatabaseHas('daftar_poli', [
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwalA->id,
            'no_antrian' => 1,
        ]);
    }

    public function test_schedule_from_another_poli_is_rejected(): void
    {
        $this->actingAs($this->pasien)
            ->from(route('pasien.daftar'))
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poliA->id,
                'id_jadwal' => $this->jadwalB->id,
                'keluhan' => 'Sakit gigi',
            ])
            ->assertRedirect(route('pasien.daftar'))
            ->assertSessionHasErrors('id_jadwal');

        $this->assertSame(0, DaftarPoli::count());
    }

    /**
     * Bukti bahwa validasi server yang menahan, bukan hanya JavaScript:
     * permintaan dikirim langsung tanpa melewati halaman form.
     */
    public function test_mismatch_is_blocked_even_without_javascript(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poliB->id,
                'id_jadwal' => $this->jadwalA->id,
                'keluhan' => 'Sakit gigi',
            ])
            ->assertSessionHasErrors('id_jadwal');

        $this->assertSame(0, DaftarPoli::count());
    }

    public function test_valid_pair_still_assigns_incrementing_queue_numbers(): void
    {
        $pasien2 = User::create([
            'nama' => 'Pasien Dua',
            'role' => 'pasien',
            'no_rm' => '202610-778',
            'email' => 'pasien2@jadwal.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($this->pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => $this->poliA->id,
            'id_jadwal' => $this->jadwalA->id,
            'keluhan' => 'Demam',
        ]);

        $this->actingAs($pasien2)->post(route('pasien.daftar.submit'), [
            'id_poli' => $this->poliA->id,
            'id_jadwal' => $this->jadwalA->id,
            'keluhan' => 'Batuk',
        ]);

        $nomor = DaftarPoli::where('id_jadwal', $this->jadwalA->id)
            ->orderBy('no_antrian')
            ->pluck('no_antrian')
            ->all();

        $this->assertSame([1, 2], $nomor);
    }
}
