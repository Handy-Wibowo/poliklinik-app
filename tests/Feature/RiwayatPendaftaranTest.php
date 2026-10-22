<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Riwayat pendaftaran poli milik pasien (PDF §C.3).
 *
 * Fokus: daftar milik pasien sendiri terbaru dulu, kolom yang diminta PDF,
 * tombol Detail hanya untuk yang sudah diperiksa, halaman detail berisi
 * catatan dokter + obat + total biaya, menu sidebar, dan jumlah query wajar.
 */
class RiwayatPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private User $dokter;

    private User $pasien;

    private User $pasienLain;

    private Poli $poli;

    private JadwalPeriksa $jadwal;

    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokter = User::create([
            'nama' => 'dr. Riwayat',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter@riw.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Riwayat',
            'role' => 'pasien',
            'no_rm' => '202610-941',
            'email' => 'pasien@riw.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasienLain = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'no_rm' => '202610-942',
            'email' => 'lain@riw.test',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->obat = Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Strip',
            'harga' => 5000,
            'stok' => 100,
        ]);
    }

    private function daftar(int $nomor, string $status, ?User $pasien = null): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => ($pasien ?? $this->pasien)->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Demam '.$nomor,
            'no_antrian' => $nomor,
            'status' => $status,
        ]);
    }

    private function periksa(DaftarPoli $daftar, string $catatan = 'Istirahat 3 hari'): Periksa
    {
        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => $catatan,
            'biaya_periksa' => 155000,
            'status_pembayaran' => Periksa::STATUS_BELUM,
        ]);

        DetailPeriksa::create([
            'id_periksa' => $periksa->id,
            'id_obat' => $this->obat->id,
        ]);

        return $periksa;
    }

    public function test_history_lists_only_the_logged_in_patients_registrations(): void
    {
        // Nomor antrian dipakai sebagai penanda baris karena tabel hanya
        // menampilkan kolom yang diminta PDF (keluhan tidak termasuk).
        $this->daftar(71, DaftarPoli::STATUS_SELESAI);
        $this->daftar(72, DaftarPoli::STATUS_MENUNGGU, $this->pasienLain);

        $html = preg_replace(
            '/\s+/',
            '',
            $this->actingAs($this->pasien)
                ->get(route('riwayat-pendaftaran.index'))
                ->assertOk()
                ->getContent()
        );

        $this->assertStringContainsString('>71<', $html);
        $this->assertStringNotContainsString('>72<', $html);
    }

    public function test_history_shows_every_column_the_pdf_requires(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);

        $response = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Poli', 'Dokter', 'Tanggal Jadwal', 'No. Antrian', 'Status',
        ]);
        // Nilai yang harus tampil.
        $response->assertSee('Poli Umum');
        $response->assertSee('dr. Riwayat');
        $response->assertSee('Senin');
        $response->assertSee('Selesai');
    }

    public function test_history_is_ordered_newest_first(): void
    {
        $this->daftar(81, DaftarPoli::STATUS_SELESAI);
        $this->daftar(82, DaftarPoli::STATUS_SELESAI);

        $html = preg_replace(
            '/\s+/',
            '',
            $this->actingAs($this->pasien)
                ->get(route('riwayat-pendaftaran.index'))
                ->getContent()
        );

        // Pendaftaran dengan id lebih besar (nomor 82) harus muncul lebih dulu.
        $this->assertLessThan(
            mb_strpos($html, '>81<'),
            mb_strpos($html, '>82<'),
            'Pendaftaran terbaru harus muncul lebih dulu.'
        );
    }

    public function test_detail_button_only_appears_for_examined_registrations(): void
    {
        $sudah = $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->periksa($sudah);

        $belum = $this->daftar(2, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.index'));

        $response->assertOk();
        $response->assertSee(route('riwayat-pendaftaran.show', $sudah->id), false);
        $response->assertDontSee(route('riwayat-pendaftaran.show', $belum->id), false);
        $response->assertSee('Belum diperiksa');
    }

    public function test_detail_page_shows_doctor_notes_medicines_and_total_cost(): void
    {
        $daftar = $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->periksa($daftar, 'Banyak istirahat dan minum air');

        $response = $this->actingAs($this->pasien)
            ->get(route('riwayat-pendaftaran.show', $daftar->id));

        $response->assertOk();
        $response->assertSee('Catatan Dokter');
        $response->assertSee('Banyak istirahat dan minum air');
        $response->assertSee('Obat yang Diresepkan');
        $response->assertSee('Paracetamol');
        $response->assertSee('Rp 5.000');
        $response->assertSee('Total Biaya Periksa');
        $response->assertSee('Rp 155.000');
    }

    public function test_patient_cannot_open_another_patients_history_detail(): void
    {
        $milikOrangLain = $this->daftar(1, DaftarPoli::STATUS_SELESAI, $this->pasienLain);
        $this->periksa($milikOrangLain);

        $this->actingAs($this->pasien)
            ->get(route('riwayat-pendaftaran.show', $milikOrangLain->id))
            ->assertNotFound();
    }

    public function test_sidebar_has_the_history_menu(): void
    {
        $this->actingAs($this->pasien)
            ->get(route('riwayat-pendaftaran.index'))
            ->assertOk()
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee(route('riwayat-pendaftaran.index'), false);
    }

    public function test_history_page_uses_a_bounded_number_of_queries(): void
    {
        foreach (range(1, 10) as $i) {
            $daftar = $this->daftar($i, DaftarPoli::STATUS_SELESAI);
            $this->periksa($daftar);
        }

        $jumlahQuery = 0;
        DB::listen(function () use (&$jumlahQuery) {
            $jumlahQuery++;
        });

        $this->actingAs($this->pasien)
            ->get(route('riwayat-pendaftaran.index'))
            ->assertOk();

        // Terukur 6 query untuk 10 baris; batas 15 membedakan dari N+1.
        $this->assertLessThanOrEqual(
            15,
            $jumlahQuery,
            'Riwayat pendaftaran tidak boleh melakukan query berlebihan (N+1).'
        );
    }

    public function test_empty_state_when_patient_has_no_registration(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('riwayat-pendaftaran.index'));

        $response->assertOk();
        $response->assertSee('Belum ada riwayat pendaftaran.');
    }

    public function test_admin_and_doctor_cannot_open_patient_history(): void
    {
        $this->actingAs($this->dokter)
            ->get(route('riwayat-pendaftaran.index'))
            ->assertForbidden();

        $admin = User::create([
            'nama' => 'Admin Riwayat',
            'role' => 'admin',
            'email' => 'admin@riw.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->get(route('riwayat-pendaftaran.index'))
            ->assertForbidden();
    }
}
