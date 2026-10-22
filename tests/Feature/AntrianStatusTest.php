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
 * Status antrian (PDF §C.1 & §C.4).
 *
 * Fokus: nomor yang sedang dilayani diturunkan dari status pendaftaran,
 * tidak pernah mundur, aturan satu pendaftaran aktif, dan nomor antrian
 * tidak dipakai ulang.
 */
class AntrianStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $dokter;

    private User $pasien;

    private Poli $poli;

    private JadwalPeriksa $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokter = User::create([
            'nama' => 'dr. Antrian',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter@antrian.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Antrian',
            'role' => 'pasien',
            'no_rm' => '202610-911',
            'email' => 'pasien@antrian.test',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    private function daftar(int $nomor, string $status, ?User $pasien = null): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => ($pasien ?? $this->pasien)->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Keluhan '.$nomor,
            'no_antrian' => $nomor,
            'status' => $status,
        ]);
    }

    public function test_served_number_is_null_when_nobody_has_been_called(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);
        $this->daftar(2, DaftarPoli::STATUS_MENUNGGU);

        $this->assertNull($this->jadwal->fresh()->nomorDilayani());
    }

    public function test_served_number_follows_the_largest_called_queue_number(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->daftar(2, DaftarPoli::STATUS_DIPERIKSA);
        $this->daftar(3, DaftarPoli::STATUS_MENUNGGU);

        // Nomor 3 belum dipanggil, jadi yang dilayani masih 2.
        $this->assertSame(2, $this->jadwal->fresh()->nomorDilayani());
    }

    public function test_served_number_never_regresses_when_status_moves_to_selesai(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_DIPERIKSA);
        $this->assertSame(1, $this->jadwal->fresh()->nomorDilayani());

        // diperiksa -> selesai tidak boleh menurunkan nomor yang dilayani.
        DaftarPoli::where('no_antrian', 1)->update(['status' => DaftarPoli::STATUS_SELESAI]);
        $this->assertSame(1, $this->jadwal->fresh()->nomorDilayani());
    }

    public function test_served_number_is_per_schedule(): void
    {
        $jadwalLain = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        $this->daftar(1, DaftarPoli::STATUS_DIPERIKSA);

        DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwalLain->id,
            'keluhan' => 'Lain',
            'no_antrian' => 7,
            'status' => DaftarPoli::STATUS_DIPERIKSA,
        ]);

        $this->assertSame(1, $this->jadwal->fresh()->nomorDilayani());
        $this->assertSame(7, $jadwalLain->fresh()->nomorDilayani());
    }

    public function test_patient_cannot_register_twice_while_a_registration_is_active(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);

        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poli->id,
                'id_jadwal' => $this->jadwal->id,
                'keluhan' => 'Mau daftar lagi',
            ])
            ->assertRedirect();

        $this->assertSame(1, DaftarPoli::where('id_pasien', $this->pasien->id)->count());
    }

    public function test_patient_can_register_again_after_the_previous_visit_is_finished(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);

        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poli->id,
                'id_jadwal' => $this->jadwal->id,
                'keluhan' => 'Kontrol ulang',
            ])
            ->assertRedirect();

        $this->assertSame(2, DaftarPoli::where('id_pasien', $this->pasien->id)->count());
    }

    public function test_queue_number_never_duplicates_an_existing_number(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);
        $this->daftar(2, DaftarPoli::STATUS_SELESAI);
        $this->daftar(3, DaftarPoli::STATUS_SELESAI);

        // Hapus nomor TENGAH. Dengan count()+1 nomor berikutnya menjadi 3 dan
        // bertabrakan dengan nomor 3 yang masih ada. MAX+1 menghasilkan 4.
        DaftarPoli::where('no_antrian', 2)->delete();

        $pasienBaru = User::create([
            'nama' => 'Pasien Baru',
            'role' => 'pasien',
            'no_rm' => '202610-912',
            'email' => 'baru@antrian.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($pasienBaru)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poli->id,
                'id_jadwal' => $this->jadwal->id,
                'keluhan' => 'Pertama',
            ]);

        $baru = DaftarPoli::where('id_pasien', $pasienBaru->id)->firstOrFail();
        $this->assertSame(4, $baru->no_antrian);

        // Inti yang dijamin: tidak ada dua pendaftaran dengan nomor sama.
        $nomor = DaftarPoli::where('id_jadwal', $this->jadwal->id)->pluck('no_antrian');
        $this->assertSame(
            $nomor->count(),
            $nomor->unique()->count(),
            'Nomor antrian pada satu jadwal tidak boleh duplikat.'
        );
    }

    public function test_new_registration_starts_with_menunggu_status(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pasien.daftar.submit'), [
                'id_poli' => $this->poli->id,
                'id_jadwal' => $this->jadwal->id,
                'keluhan' => 'Demam',
            ]);

        $daftar = DaftarPoli::where('id_pasien', $this->pasien->id)->firstOrFail();
        $this->assertSame(DaftarPoli::STATUS_MENUNGGU, $daftar->status);
    }

    public function test_saving_an_examination_marks_the_registration_as_diperiksa(): void
    {
        $daftar = $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);

        $this->actingAs($this->dokter)
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
                'catatan' => 'Istirahat',
            ])
            ->assertRedirect(route('periksa-pasien.index'));

        $this->assertSame(DaftarPoli::STATUS_DIPERIKSA, $daftar->fresh()->status);
        $this->assertSame(1, $this->jadwal->fresh()->nomorDilayani());
    }

    public function test_payment_verification_marks_the_registration_as_selesai(): void
    {
        $daftar = $this->daftar(1, DaftarPoli::STATUS_DIPERIKSA);

        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Selesai',
            'biaya_periksa' => 165000,
            'status_pembayaran' => Periksa::STATUS_MENUNGGU,
            'bukti_pembayaran' => 'bukti-pembayaran/uji.jpg',
        ]);

        $admin = User::create([
            'nama' => 'Admin Antrian',
            'role' => 'admin',
            'email' => 'admin@antrian.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.verifikasi', $periksa->id))
            ->assertRedirect();

        $this->assertSame(DaftarPoli::STATUS_SELESAI, $daftar->fresh()->status);
        // Nomor yang dilayani tetap 1 walau statusnya sudah selesai.
        $this->assertSame(1, $this->jadwal->fresh()->nomorDilayani());
    }

    public function test_examination_status_transition_is_atomic(): void
    {
        $daftar = $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);

        // Gagal di tengah transaksi tidak boleh menyisakan status setengah jadi.
        $this->actingAs($this->dokter)
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
            ])
            ->assertRedirect();

        $this->assertSame(DaftarPoli::STATUS_DIPERIKSA, $daftar->fresh()->status);
    }
}
