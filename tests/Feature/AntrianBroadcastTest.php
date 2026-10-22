<?php

namespace Tests\Feature;

use App\Events\AntrianDiperbarui;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Antrian realtime lewat Reverb + Echo (PDF §C.4).
 *
 * Yang diuji di sini: event benar-benar dipancarkan pada setiap perubahan
 * status, bentuk payload-nya aman (tanpa identitas pasien), dan halaman
 * tetap benar tanpa WebSocket (progressive enhancement).
 */
class AntrianBroadcastTest extends TestCase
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
            'nama' => 'dr. Realtime',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter@rt.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Realtime',
            'role' => 'pasien',
            'no_rm' => '202610-931',
            'email' => 'pasien@rt.test',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    private function daftar(int $nomor, string $status): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Keluhan',
            'no_antrian' => $nomor,
            'status' => $status,
        ]);
    }

    public function test_event_broadcasts_now_on_the_public_antrian_channel(): void
    {
        $event = new AntrianDiperbarui(7, 3, 12);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);

        $channels = $event->broadcastOn();
        $this->assertCount(1, $channels);
        $this->assertInstanceOf(Channel::class, $channels[0]);
        $this->assertSame('antrian', $channels[0]->name);
        $this->assertSame('antrian.diperbarui', $event->broadcastAs());
    }

    public function test_payload_carries_no_patient_identity(): void
    {
        $event = new AntrianDiperbarui(7, 3, 12);
        $payload = $event->broadcastWith();

        $this->assertSame(
            ['id_jadwal' => 7, 'id_poli' => 3, 'nomor' => 12],
            $payload
        );

        // Tidak ada nama, no_rm, email, atau id pasien pada payload publik.
        foreach (['nama', 'no_rm', 'email', 'id_pasien', 'pasien'] as $terlarang) {
            $this->assertArrayNotHasKey($terlarang, $payload);
        }
    }

    public function test_saving_an_examination_broadcasts_the_new_served_number(): void
    {
        Event::fake([AntrianDiperbarui::class]);

        $daftar = $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);

        $this->actingAs($this->dokter)
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
                'catatan' => 'Istirahat',
            ])
            ->assertRedirect(route('periksa-pasien.index'));

        Event::assertDispatched(
            AntrianDiperbarui::class,
            fn (AntrianDiperbarui $event) => $event->idJadwal === $this->jadwal->id
                && $event->nomor === 1
                && $event->idPoli === $this->poli->id
        );
    }

    public function test_payment_verification_broadcasts_the_served_number(): void
    {
        Event::fake([AntrianDiperbarui::class]);

        $daftar = $this->daftar(2, DaftarPoli::STATUS_DIPERIKSA);

        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Selesai',
            'biaya_periksa' => 165000,
            'status_pembayaran' => Periksa::STATUS_MENUNGGU,
            'bukti_pembayaran' => 'bukti-pembayaran/uji.jpg',
        ]);

        $admin = User::create([
            'nama' => 'Admin RT',
            'role' => 'admin',
            'email' => 'admin@rt.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.verifikasi', $periksa->id))
            ->assertRedirect();

        Event::assertDispatched(
            AntrianDiperbarui::class,
            fn (AntrianDiperbarui $event) => $event->idJadwal === $this->jadwal->id
                && $event->nomor === 2
        );
    }

    public function test_broadcast_failure_does_not_roll_back_the_examination(): void
    {
        // Simulasikan Reverb mati: dispatch melempar exception.
        Event::listen(AntrianDiperbarui::class, function () {
            throw new \RuntimeException('Reverb tidak tersedia');
        });

        $daftar = $this->daftar(1, DaftarPoli::STATUS_MENUNGGU);

        $this->actingAs($this->dokter)
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => '[]',
                'biaya_periksa' => 0,
            ])
            ->assertRedirect(route('periksa-pasien.index'));

        // Pemeriksaan tetap tersimpan dan status tetap berpindah.
        $this->assertSame(1, Periksa::where('id_daftar_poli', $daftar->id)->count());
        $this->assertSame(DaftarPoli::STATUS_DIPERIKSA, $daftar->fresh()->status);
    }

    public function test_dashboard_still_renders_correct_numbers_without_websocket(): void
    {
        $this->daftar(5, DaftarPoli::STATUS_DIPERIKSA);

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        // Nomor dirender server-side; Echo hanya menambal bila tersedia.
        $html = preg_replace('/\s+/', '', $response->getContent());
        $this->assertStringContainsString('data-jadwal-id="'.$this->jadwal->id.'"', $html);
        $this->assertStringContainsString('>5<', $html);
    }

    public function test_antrian_channel_is_public_so_no_authorization_is_needed(): void
    {
        // Channel publik tidak terdaftar di channels.php, artinya tidak ada
        // otorisasi yang diminta saat berlangganan.
        $terdaftar = collect(
            app('router')->getRoutes()->getRoutes()
        )->pluck('uri')->filter(fn ($uri) => str_contains($uri, 'broadcasting'))->values();

        $this->assertNotEmpty($terdaftar, 'Route broadcasting/auth harus terdaftar.');

        $sumber = file_get_contents(base_path('routes/channels.php'));
        $this->assertStringNotContainsString("'antrian'", $sumber, 'Channel antrian harus publik, bukan channel ber-otorisasi.');
    }
}
