<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Dropdown notifikasi di header.
 *
 * Tujuannya: pengguna bisa membaca dan menandai notifikasi tanpa
 * meninggalkan halaman yang sedang dibuka.
 */
class NotifikasiDropdownTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = User::create([
            'nama' => 'Pasien Dropdown',
            'email' => 'pasien@dropdown.test',
            'password' => 'password',
            'role' => 'pasien',
        ]);
    }

    private function buatNotifikasi(string $judul = 'Judul Uji', ?string $dibacaPada = null, ?int $menitLalu = null): void
    {
        $notifikasi = $this->pasien->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\PembayaranLunas',
            'data' => ['judul' => $judul, 'pesan' => 'Pesan untuk '.$judul],
            'read_at' => $dibacaPada,
        ]);

        if ($menitLalu !== null) {
            // created_at dipaksa berbeda supaya urutan tidak bergantung pada
            // notifikasi yang lahir dalam detik yang sama.
            $notifikasi->forceFill(['created_at' => now()->subMinutes($menitLalu)])->save();
        }
    }

    public function test_dropdown_renders_on_a_page_that_is_not_the_notification_page(): void
    {
        $this->buatNotifikasi('Pembayaran Anda lunas');

        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        // Panel ada di header, jadi isinya ikut tampil di dashboard.
        $response->assertSee('id="dropdownNotifikasi"', false);
        $response->assertSee('Pembayaran Anda lunas');
        $response->assertSee('Lihat semua notifikasi');
        // Dan halaman yang sedang dibuka tetap halaman dashboard.
        $response->assertSee('Dashboard');
    }

    public function test_dropdown_shows_unread_marker_and_mark_read_button(): void
    {
        $this->buatNotifikasi('Belum dibaca');

        $html = $this->actingAs($this->pasien)->get(route('pasien.dashboard'))->getContent();

        $this->assertStringContainsString('Baru', $html);
        $this->assertStringContainsString('Tandai dibaca', $html);
        $this->assertStringContainsString('Tandai semua dibaca', $html);
    }

    public function test_dropdown_shows_empty_message_when_there_is_nothing(): void
    {
        $response = $this->actingAs($this->pasien)->get(route('pasien.dashboard'));

        $response->assertOk();
        $response->assertSee('Belum ada notifikasi.');
        // Tanpa notifikasi, tombol "tandai semua" tidak perlu ada di panel.
        $response->assertDontSee('Tandai semua dibaca');
    }

    public function test_dropdown_lists_at_most_five_newest(): void
    {
        // Waktu dibuat eksplisit: Notif 7 paling baru, Notif 1 paling lama.
        foreach (range(1, 7) as $i) {
            $this->buatNotifikasi('Notif '.$i, null, 70 - ($i * 10));
        }

        $html = $this->actingAs($this->pasien)->get(route('pasien.dashboard'))->getContent();

        $this->assertStringContainsString('Notif 7', $html);
        // Yang paling lama tidak ikut di panel ringkas.
        $this->assertStringNotContainsString('Notif 1', $html);
        $this->assertStringNotContainsString('Notif 2', $html);
    }

    public function test_marking_read_from_dropdown_returns_to_the_same_page(): void
    {
        $this->buatNotifikasi('Judul Kembali');

        $notifikasi = $this->pasien->notifications()->firstOrFail();
        $halamanAsal = route('pasien.dashboard');

        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read', $notifikasi->id), ['kembali' => $halamanAsal])
            ->assertRedirect($halamanAsal);

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_marking_all_read_from_dropdown_returns_to_the_same_page(): void
    {
        $this->buatNotifikasi('Satu');
        $this->buatNotifikasi('Dua');

        $halamanAsal = route('pasien.dashboard');

        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read-all'), ['kembali' => $halamanAsal])
            ->assertRedirect($halamanAsal);

        $this->assertSame(0, $this->pasien->unreadNotifications()->count());
    }

    public function test_kembali_parameter_cannot_redirect_outside_the_application(): void
    {
        $this->buatNotifikasi('Judul Jahat');

        $notifikasi = $this->pasien->notifications()->firstOrFail();

        // Notifikasi uji ini tidak punya data['url'], jadi tujuan cadangannya
        // adalah halaman daftar notifikasi - bukan URL luar yang dikirim klien.
        $this->actingAs($this->pasien)
            ->post(route('notifikasi.read', $notifikasi->id), ['kembali' => 'https://contoh-jahat.test/pancing'])
            ->assertRedirect(route('notifikasi.index'));

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_full_notification_page_still_works(): void
    {
        $this->buatNotifikasi('Judul Halaman Penuh');

        $response = $this->actingAs($this->pasien)->get(route('notifikasi.index'));

        $response->assertOk();
        $response->assertSee('Judul Halaman Penuh');
        $response->assertSee('Notifikasi');
    }
}
