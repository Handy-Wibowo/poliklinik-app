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
 * Form Pendaftaran Poli ditutup bila pasien masih punya antrian aktif, dan
 * diganti ringkasan antrian yang sedang berjalan.
 *
 * Sebelumnya form tetap ditampilkan dan bisa diisi, lalu ditolak saat submit
 * dengan pesan "Anda masih memiliki pendaftaran yang belum selesai."
 */
class PendaftaranAktifTest extends TestCase
{
    use RefreshDatabase;

    private Poli $poli;

    private JadwalPeriksa $jadwal;

    private User $pasien;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poli = Poli::create(['nama_poli' => 'Poli Gigi', 'keterangan' => null]);

        $dokter = User::create([
            'nama' => 'drg. Budi',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter@aktif.test',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Jumat',
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '19:00:00',
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'no_rm' => '202610-555',
            'email' => 'pasien@aktif.test',
            'password' => Hash::make('password'),
        ]);
    }

    private function daftar(int $nomor, string $status, ?User $pasien = null): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => ($pasien ?? $this->pasien)->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Kontrol gigi',
            'no_antrian' => $nomor,
            'status' => $status,
        ]);
    }

    public function test_form_is_shown_when_patient_has_no_active_queue(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertSee('Pilih Poli');
        $response->assertDontSee('Anda masih punya pendaftaran yang berjalan');
    }

    public function test_form_is_closed_when_patient_has_a_waiting_queue(): void
    {
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertSee('Anda masih punya pendaftaran yang berjalan');

        // Ringkasan menampilkan antrian yang sedang berjalan.
        $response->assertSee('Poli Gigi');
        $response->assertSee('drg. Budi');
        $response->assertSee('Jumat');
        $response->assertSee('16:00');
        $response->assertSee('19:00');
        $response->assertSee('Nomor Antrian Anda');
        $response->assertSee('Menunggu dipanggil');
        $response->assertSee('Kontrol gigi');

        // Form-nya benar-benar tidak dirender.
        $response->assertDontSee('name="id_jadwal"', false);
        $response->assertDontSee('name="id_poli"', false);
        $response->assertDontSee('Tulis keluhan anda...');
    }

    public function test_form_is_closed_when_patient_is_being_examined(): void
    {
        $this->daftar(6, DaftarPoli::STATUS_DIPERIKSA);

        $response = $this->actingAs($this->pasien)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertSee('Anda masih punya pendaftaran yang berjalan');
        $response->assertSee('Sedang diperiksa');
        $response->assertDontSee('name="id_jadwal"', false);
    }

    public function test_form_reopens_once_the_previous_registration_is_finished(): void
    {
        $this->daftar(6, DaftarPoli::STATUS_SELESAI);

        $response = $this->actingAs($this->pasien)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertDontSee('Anda masih punya pendaftaran yang berjalan');
        $response->assertSee('Pilih Poli');
        $response->assertSee('name="id_jadwal"', false);
    }

    /**
     * Form tertutup untuk pasien ini, tetapi pasien lain tetap bisa mendaftar.
     */
    public function test_another_patient_still_sees_the_form(): void
    {
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $lain = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'no_rm' => '202610-556',
            'email' => 'lain@aktif.test',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($lain)->get(route('pasien.daftar'));

        $response->assertOk();
        $response->assertSee('Pilih Poli');
        $response->assertDontSee('Anda masih punya pendaftaran yang berjalan');
    }

    /**
     * Server tetap menolak submit ganda walaupun form sudah tertutup —
     * pertahanan berlapis, bukan hanya UI.
     */
    public function test_server_still_rejects_a_second_registration(): void
    {
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poli->id,
                'id_jadwal' => $this->jadwal->id,
                'keluhan' => 'Mau daftar lagi',
            ])
            ->assertSessionHas('type', 'error');

        $this->assertSame(1, DaftarPoli::count());
    }
}
