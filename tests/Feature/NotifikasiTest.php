<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Fitur Notifikasi (PDF §C.2).
 *
 * Fokus: satu kejadian = tepat satu notifikasi, hanya penerima yang bisa
 * melihat/menandai, jumlah belum dibaca tampil di lonceng, dan pesan kosong.
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dokter;

    private User $pasien;

    private User $pasienLain;

    private Periksa $periksa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->admin = User::create([
            'nama' => 'Admin Uji',
            'role' => 'admin',
            'email' => 'admin@notif.test',
            'password' => Hash::make('password'),
        ]);

        $this->dokter = User::create([
            'nama' => 'dr. Notif',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@notif.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Notif',
            'role' => 'pasien',
            'no_rm' => '202610-901',
            'email' => 'pasien@notif.test',
            'password' => Hash::make('password'),
        ]);

        $this->pasienLain = User::create([
            'nama' => 'Pasien Lain',
            'role' => 'pasien',
            'no_rm' => '202610-902',
            'email' => 'lain@notif.test',
            'password' => Hash::make('password'),
        ]);

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Demam',
            'no_antrian' => 1,
            'status' => DaftarPoli::STATUS_DIPERIKSA,
        ]);

        $this->periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Istirahat',
            'biaya_periksa' => 165000,
            'status_pembayaran' => Periksa::STATUS_BELUM,
        ]);
    }

    public function test_admin_verification_creates_exactly_one_notification_for_the_patient(): void
    {
        $this->periksa->update([
            'bukti_pembayaran' => 'bukti-pembayaran/uji.jpg',
            'status_pembayaran' => Periksa::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verifikasi', $this->periksa->id))
            ->assertRedirect();

        // Tepat satu, bukan dua.
        $this->assertSame(1, $this->pasien->notifications()->count());

        $notifikasi = $this->pasien->notifications()->first();
        $this->assertSame('App\Notifications\PembayaranLunas', $notifikasi->type);
        $this->assertSame('pembayaran_lunas', $notifikasi->data['tipe']);
        $this->assertStringContainsString('lunas', $notifikasi->data['pesan']);
        $this->assertNull($notifikasi->read_at);

        // Pihak lain tidak menerima apa pun.
        $this->assertSame(0, $this->dokter->notifications()->count());
        $this->assertSame(0, $this->pasienLain->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_verifying_twice_does_not_duplicate_the_notification(): void
    {
        $this->periksa->update([
            'bukti_pembayaran' => 'bukti-pembayaran/uji.jpg',
            'status_pembayaran' => Periksa::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verifikasi', $this->periksa->id));
        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verifikasi', $this->periksa->id));

        $this->assertSame(1, $this->pasien->notifications()->count());
    }

    public function test_proof_upload_creates_exactly_one_notification_for_the_examining_doctor(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), [
                'bukti' => UploadedFile::fake()->image('bukti.jpg', 400, 600),
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->dokter->notifications()->count());

        $notifikasi = $this->dokter->notifications()->first();
        $this->assertSame('App\Notifications\BuktiPembayaranDiunggah', $notifikasi->type);
        $this->assertSame('bukti_pembayaran_diunggah', $notifikasi->data['tipe']);
        $this->assertStringContainsString('Pasien Notif', $notifikasi->data['pesan']);

        // Pasien sendiri tidak dinotifikasi oleh unggahannya.
        $this->assertSame(0, $this->pasien->notifications()->count());
    }

    public function test_notification_page_shows_only_the_logged_in_users_notifications(): void
    {
        $this->pasien->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Milik Pasien', 'pesan' => 'Pesan untuk pasien.'],
            'read_at' => null,
        ]);

        $this->pasienLain->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Milik Orang Lain', 'pesan' => 'Pesan orang lain.'],
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->pasien)->get(route('notifikasi.index'));

        $response->assertOk();
        $response->assertSee('Milik Pasien');
        $response->assertDontSee('Milik Orang Lain');
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $milikOrangLain = $this->pasienLain->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Rahasia', 'pesan' => 'Bukan untuk Anda.'],
            'read_at' => null,
        ]);

        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read', $milikOrangLain->id))
            ->assertNotFound();

        $this->assertNull($milikOrangLain->fresh()->read_at);
    }

    public function test_mark_as_read_clears_the_notification(): void
    {
        $notifikasi = $this->pasien->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Judul', 'pesan' => 'Pesan.', 'url' => route('pembayaran.index')],
            'read_at' => null,
        ]);

        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read', $notifikasi->id))
            ->assertRedirect(route('pembayaran.index'));

        $this->assertNotNull($notifikasi->fresh()->read_at);
        $this->assertSame(0, $this->pasien->unreadNotifications()->count());
    }

    public function test_mark_all_read_clears_every_unread_notification(): void
    {
        foreach (range(1, 3) as $i) {
            $this->pasien->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\PembayaranLunas',
                'data' => ['judul' => 'Judul '.$i, 'pesan' => 'Pesan '.$i],
                'read_at' => null,
            ]);
        }

        $this->assertSame(3, $this->pasien->unreadNotifications()->count());

        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read-all'))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertSame(0, $this->pasien->unreadNotifications()->count());
    }

    public function test_bell_shows_unread_count_in_the_navbar(): void
    {
        foreach (range(1, 2) as $i) {
            $this->pasien->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\PembayaranLunas',
                'data' => ['judul' => 'Judul '.$i, 'pesan' => 'Pesan '.$i],
                'read_at' => null,
            ]);
        }

        $response = $this->actingAs($this->pasien)->get(route('pembayaran.index'));

        $response->assertOk();
        $response->assertSee(route('notifikasi.index'), false);
        // Blade menyisipkan spasi/newline di dalam badge, jadi cocokkan dengan regex.
        $this->assertMatchesRegularExpression(
            '/min-w-\[18px\][^>]*>\s*2\s*<\/span>/',
            $response->getContent(),
            'Badge lonceng harus menampilkan jumlah notifikasi belum dibaca.'
        );
    }

    public function test_notification_page_shows_empty_message_when_there_is_nothing(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('notifikasi.index'));

        $response->assertOk();
        $response->assertSee('Belum ada notifikasi.');
    }

    public function test_notifications_are_listed_newest_first(): void
    {
        $lama = $this->pasien->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Judul Lama', 'pesan' => 'Pesan lama.'],
            'read_at' => null,
        ]);
        $lama->forceFill(['created_at' => now()->subDays(2)])->save();

        $baru = $this->pasien->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => 'Judul Baru', 'pesan' => 'Pesan baru.'],
            'read_at' => null,
        ]);
        $baru->forceFill(['created_at' => now()])->save();

        $html = $this->actingAs($this->pasien)->get(route('notifikasi.index'))->getContent();

        $this->assertLessThan(
            mb_strpos($html, 'Judul Lama'),
            mb_strpos($html, 'Judul Baru'),
            'Notifikasi terbaru harus muncul lebih dulu.'
        );
    }

    public function test_sidebar_has_a_notification_entry_for_every_role(): void
    {
        foreach ([$this->admin, $this->dokter, $this->pasien] as $user) {
            $this->actingAs($user)
                ->get(route('notifikasi.index'))
                ->assertOk()
                ->assertSee(route('notifikasi.index'), false);
        }
    }
}
