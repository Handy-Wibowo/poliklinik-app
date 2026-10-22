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
 * Label antrian di dashboard pasien.
 *
 * "Sedang Dilayani: 4" mudah dibaca sebagai "4 orang sedang menunggu",
 * padahal 4 adalah NOMOR yang sedang dipanggil. Label diganti menjadi
 * "Nomor Dipanggil" dan banner menyebut berapa nomor lagi sebelum giliran.
 */
class NomorDipanggilTest extends TestCase
{
    use RefreshDatabase;

    private JadwalPeriksa $jadwal;

    private User $pasien;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Gigi', 'keterangan' => null]);

        $dokter = User::create([
            'nama' => 'drg. Budi',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@nomor.test',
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
            'email' => 'pasien@nomor.test',
            'password' => Hash::make('password'),
        ]);
    }

    private function daftar(int $nomor, string $status): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Kontrol',
            'no_antrian' => $nomor,
            'status' => $status,
        ]);
    }

    /**
     * Nilai yang ditampilkan adalah nomor, bukan jumlah orang.
     */
    public function test_banner_labels_the_called_value_as_a_number(): void
    {
        foreach ([1, 2, 3, 4] as $nomor) {
            $this->daftar($nomor, DaftarPoli::STATUS_SELESAI);
        }
        $this->daftar(5, DaftarPoli::STATUS_DIPERIKSA);
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Nomor Antrian Anda');
        $response->assertSee('Nomor Dipanggil');
        $response->assertDontSee('Sedang Dilayani');
    }

    /**
     * Sisa antrian menghitung nomor di depan yang belum selesai, termasuk yang
     * sedang diperiksa. Di sini nomor 4 (diperiksa) dan 5 (menunggu) masih
     * harus rampung sebelum pasien, jadi sisanya 2 — bukan 4.
     */
    public function test_banner_counts_numbers_still_unfinished_ahead(): void
    {
        foreach ([1, 2, 3] as $nomor) {
            $this->daftar($nomor, DaftarPoli::STATUS_SELESAI);
        }
        $this->daftar(4, DaftarPoli::STATUS_DIPERIKSA);
        $this->daftar(5, DaftarPoli::STATUS_MENUNGGU);
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Masih ada 2 nomor sebelum Anda.');
    }

    public function test_finished_numbers_are_not_counted_as_waiting(): void
    {
        foreach ([1, 2, 3, 4] as $nomor) {
            $this->daftar($nomor, DaftarPoli::STATUS_SELESAI);
        }
        $this->daftar(5, DaftarPoli::STATUS_MENUNGGU);
        $this->daftar(6, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Masih ada 1 nomor sebelum Anda.');
    }

    public function test_banner_says_you_are_next_when_nobody_waits_ahead(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->daftar(2, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Anda berikutnya dipanggil.');
    }

    /**
     * Saat pasien sedang diperiksa, kalimat sisa antrian tidak ditampilkan.
     */
    public function test_remaining_count_is_hidden_while_being_examined(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_DIPERIKSA);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Sedang diperiksa');
        $response->assertDontSee('nomor sebelum Anda');
        $response->assertDontSee('Anda berikutnya dipanggil.');
    }

    /**
     * Hitungan tetap benar bila ada nomor yang dihapus di tengah antrian:
     * yang dihitung adalah baris yang belum selesai, bukan selisih nomor.
     */
    public function test_count_survives_a_deleted_queue_number(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->daftar(2, DaftarPoli::STATUS_SELESAI);
        $hapus = $this->daftar(3, DaftarPoli::STATUS_MENUNGGU);
        $this->daftar(4, DaftarPoli::STATUS_MENUNGGU);

        $hapus->delete();

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        // Nomor 4 adalah pasien; tidak ada baris belum selesai di depannya.
        $response->assertSee('Anda berikutnya dipanggil.');
    }
}
