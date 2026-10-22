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
use Tests\TestCase;

/**
 * C8 — unggah bukti pembayaran oleh pasien dan verifikasi oleh admin.
 */
class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;

    private User $pasienLain;

    private User $admin;

    private Periksa $periksa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $dokter = User::create([
            'nama' => 'dr. Ayu',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->admin = User::create([
            'nama' => 'Admin Uji',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Satu',
            'role' => 'pasien',
            'no_rm' => '202610-001',
            'email' => 'pasien1@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasienLain = User::create([
            'nama' => 'Pasien Dua',
            'role' => 'pasien',
            'no_rm' => '202610-002',
            'email' => 'pasien2@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Demam',
            'no_antrian' => 1,
        ]);

        $this->periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Istirahat',
            'biaya_periksa' => 165000,
        ]);
    }

    private function gambar(): UploadedFile
    {
        return UploadedFile::fake()->image('bukti.jpg', 400, 300);
    }

    public function test_patient_sees_own_bill(): void
    {
        $this->actingAs($this->pasien)
            ->get(route('pembayaran.index'))
            ->assertOk()
            ->assertSee('165.000')
            ->assertSee('Belum Bayar');
    }

    public function test_patient_does_not_see_other_patients_bill(): void
    {
        $this->actingAs($this->pasienLain)
            ->get(route('pembayaran.index'))
            ->assertOk()
            ->assertDontSee('165.000')
            ->assertSee('Belum ada tagihan pembayaran');
    }

    public function test_upload_stores_proof_and_sets_menunggu(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), ['bukti' => $this->gambar()])
            ->assertRedirect(route('pembayaran.index'));

        $segar = $this->periksa->fresh();

        $this->assertSame(Periksa::STATUS_MENUNGGU, $segar->status_pembayaran);
        $this->assertNotNull($segar->bukti_pembayaran);
        Storage::disk('local')->assertExists($segar->bukti_pembayaran);
    }

    public function test_upload_rejects_non_image(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), [
                'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('bukti');

        $this->assertNull($this->periksa->fresh()->bukti_pembayaran);
    }

    public function test_upload_rejects_oversized_image(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), [
                'bukti' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ])
            ->assertSessionHasErrors('bukti');

        $this->assertNull($this->periksa->fresh()->bukti_pembayaran);
    }

    public function test_patient_cannot_upload_for_another_patients_bill(): void
    {
        $this->actingAs($this->pasienLain)
            ->post(route('pembayaran.upload', $this->periksa->id), ['bukti' => $this->gambar()])
            ->assertForbidden();

        $this->assertNull($this->periksa->fresh()->bukti_pembayaran);
    }

    public function test_admin_sees_pending_bills_and_can_view_proof(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), ['bukti' => $this->gambar()]);

        $path = $this->periksa->fresh()->bukti_pembayaran;

        $this->actingAs($this->admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Pasien Satu')
            ->assertSee('Lihat Bukti');

        $this->actingAs($this->admin)
            ->get(route('admin.pembayaran.bukti', $this->periksa->id))
            ->assertOk()
            ->assertHeader('content-type', Storage::disk('local')->mimeType($path));
    }

    public function test_admin_verification_marks_bill_lunas(): void
    {
        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), ['bukti' => $this->gambar()]);

        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verifikasi', $this->periksa->id))
            ->assertRedirect(route('admin.pembayaran.index'));

        $segar = $this->periksa->fresh();

        $this->assertSame(Periksa::STATUS_LUNAS, $segar->status_pembayaran);
        $this->assertNotNull($segar->diverifikasi_pada);
        $this->assertSame($this->admin->id, $segar->diverifikasi_oleh);
    }

    public function test_patient_cannot_upload_after_lunas(): void
    {
        $this->periksa->update([
            'status_pembayaran' => Periksa::STATUS_LUNAS,
            'bukti_pembayaran' => 'bukti-pembayaran/lama.jpg',
        ]);

        $this->actingAs($this->pasien)
            ->post(route('pembayaran.upload', $this->periksa->id), ['bukti' => $this->gambar()])
            ->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas('error');

        $this->assertSame('bukti-pembayaran/lama.jpg', $this->periksa->fresh()->bukti_pembayaran);
    }

    public function test_admin_verifikasi_requires_proof(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verifikasi', $this->periksa->id))
            ->assertStatus(422);

        $this->assertSame(Periksa::STATUS_BELUM, $this->periksa->fresh()->status_pembayaran);
    }

    public function test_pembayaran_routes_require_correct_role(): void
    {
        $this->actingAs($this->admin)->get(route('pembayaran.index'))->assertForbidden();
        $this->actingAs($this->pasien)->get(route('admin.pembayaran.index'))->assertForbidden();
    }

    public function test_proof_route_404_when_no_proof(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pembayaran.bukti', $this->periksa->id))
            ->assertNotFound();
    }

    public function test_sidebar_shows_pembayaran_menu_for_patient(): void
    {
        $this->actingAs($this->pasien)
            ->get(route('pembayaran.index'))
            ->assertSee('Pembayaran');
    }

    public function test_sidebar_shows_verifikasi_menu_for_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pembayaran.index'))
            ->assertSee('Verifikasi Pembayaran');
    }
}
