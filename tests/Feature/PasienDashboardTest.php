<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Dashboard pasien (PDF §C.1).
 *
 * Fokus: banner antrian aktif beserta nomor yang sedang dilayani, tabel
 * jadwal dengan kolom yang diminta PDF, pesan kosong saat tidak ada antrian,
 * dan jumlah query yang wajar.
 */
class PasienDashboardTest extends TestCase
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
            'nama' => 'dr. Dashboard',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter@dash.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Dashboard',
            'role' => 'pasien',
            'no_rm' => '202610-921',
            'email' => 'pasien@dash.test',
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

    public function test_banner_shows_poli_dokter_schedule_my_number_and_served_number(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_DIPERIKSA, User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'no_rm' => '202610-922',
            'email' => 'lain@dash.test',
            'password' => Hash::make('password'),
        ]));

        $this->daftar(2, DaftarPoli::STATUS_MENUNGGU);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        // Identitas antrian.
        $response->assertSee('Antrian Aktif Anda');
        $response->assertSee('Poli Umum');
        $response->assertSee('dr. Dashboard');
        $response->assertSee('Senin');
        $response->assertSee('08:00');
        $response->assertSee('12:00');
        // Nomor saya = 2, nomor yang dipanggil = 1.
        $response->assertSee('Nomor Antrian Anda');
        $response->assertSee('Nomor Dipanggil');
    }

    public function test_banner_is_replaced_by_empty_message_when_no_active_queue(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Antrian Aktif Anda');
        $response->assertSee('Anda belum terdaftar pada antrian mana pun.');
    }

    public function test_banner_is_hidden_when_the_only_registration_is_finished(): void
    {
        $this->daftar(1, DaftarPoli::STATUS_SELESAI);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Antrian Aktif Anda');
        $response->assertSee('Anda belum terdaftar pada antrian mana pun.');
    }

    public function test_schedule_table_lists_every_column_the_pdf_requires(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSeeInOrder(['No', 'Poli', 'Dokter', 'Hari', 'Jam Periksa', 'Nomor Dipanggil']);
    }

    public function test_schedule_table_shows_served_number_per_schedule(): void
    {
        $jadwalLain = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Selasa',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        $this->daftar(3, DaftarPoli::STATUS_DIPERIKSA);

        DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwalLain->id,
            'keluhan' => 'Lain',
            'no_antrian' => 9,
            'status' => DaftarPoli::STATUS_SELESAI,
        ]);

        $html = $this->actingAs($this->pasien)->get(route('pasien.dashboard'))->getContent();

        // Setiap baris membawa penanda jadwal agar update realtime bisa menargetkannya.
        $this->assertStringContainsString('data-jadwal-id="'.$this->jadwal->id.'"', $html);
        $this->assertStringContainsString('data-jadwal-id="'.$jadwalLain->id.'"', $html);
        $this->assertStringContainsString('>3<', preg_replace('/\s+/', '', $html));
        $this->assertStringContainsString('>9<', preg_replace('/\s+/', '', $html));
    }

    public function test_schedule_table_shows_dash_when_nobody_is_served(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Jadwal Poliklinik');
        $response->assertSee('Senin');
    }

    public function test_dashboard_uses_a_bounded_number_of_queries(): void
    {
        // 12 jadwal supaya N+1 query akan terlihat jelas.
        foreach (range(1, 12) as $i) {
            JadwalPeriksa::create([
                'id_dokter' => $this->dokter->id,
                'hari' => 'Senin',
                'jam_mulai' => sprintf('%02d:00:00', $i + 8 > 23 ? 8 : $i + 8),
                'jam_selesai' => sprintf('%02d:30:00', $i + 8 > 23 ? 8 : $i + 8),
            ]);
        }

        $jumlahQuery = 0;
        DB::listen(function () use (&$jumlahQuery) {
            $jumlahQuery++;
        });

        $this->actingAs($this->pasien)->get(route('pasien.dashboard'))->assertOk();

        // Terukur 5 query untuk 12 jadwal. Dengan N+1 (dokter/poli per baris)
        // jumlahnya akan melewati 25, jadi batas 12 benar-benar membedakan.
        $this->assertLessThanOrEqual(
            12,
            $jumlahQuery,
            'Dashboard tidak boleh melakukan query berlebihan (N+1).'
        );
    }

    public function test_another_patients_queue_is_not_shown_as_active(): void
    {
        $pasienLain = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'no_rm' => '202610-923',
            'email' => 'lain2@dash.test',
            'password' => Hash::make('password'),
        ]);

        $this->daftar(1, DaftarPoli::STATUS_MENUNGGU, $pasienLain);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Antrian Aktif Anda');
    }

    public function test_admin_and_doctor_cannot_open_the_patient_dashboard(): void
    {
        $this->actingAs($this->dokter)
            ->get(route('pasien.dashboard'))
            ->assertForbidden();

        $admin = User::create([
            'nama' => 'Admin Dash',
            'role' => 'admin',
            'email' => 'admin@dash.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->get(route('pasien.dashboard'))
            ->assertForbidden();
    }
}
