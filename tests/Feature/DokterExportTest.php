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
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * C7 — export Jadwal Periksa dan Riwayat Pasien untuk dokter, dibatasi pada
 * data milik dokter yang sedang login.
 */
class DokterExportTest extends TestCase
{
    use RefreshDatabase;

    private User $dokterA;

    private User $dokterB;

    private Poli $poli;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokterA = User::create([
            'nama' => 'dr. Ayu',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter.a@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->dokterB = User::create([
            'nama' => 'dr. Bagus',
            'role' => 'dokter',
            'id_poli' => $this->poli->id,
            'email' => 'dokter.b@test.local',
            'password' => Hash::make('password'),
        ]);
    }

    /** @return array<int, array<int, mixed>> */
    private function bacaXlsx(TestResponse $response): array
    {
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        $rows = IOFactory::load($path)->getActiveSheet()->toArray();
        @unlink($path);

        return $rows;
    }

    private function buatJadwal(User $dokter, string $hari, string $mulai, string $selesai): JadwalPeriksa
    {
        return JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
        ]);
    }

    private function buatPeriksa(User $dokter, string $namaPasien, int $biaya = 165000): Periksa
    {
        $pasien = User::create([
            'nama' => $namaPasien,
            'role' => 'pasien',
            'no_rm' => '202610-'.substr((string) crc32($namaPasien), 0, 3),
            'email' => strtolower(str_replace(' ', '.', $namaPasien)).'@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwal = $this->buatJadwal($dokter, 'Senin', '08:00:00', '12:00:00');

        $daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Demam',
            'no_antrian' => 1,
        ]);

        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Istirahat 3 hari',
            'biaya_periksa' => $biaya,
        ]);

        $obat = Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Strip',
            'harga' => 5000,
            'stok' => 10,
        ]);

        DetailPeriksa::create(['id_periksa' => $periksa->id, 'id_obat' => $obat->id]);

        return $periksa;
    }

    public function test_jadwal_export_only_contains_logged_in_doctor_rows(): void
    {
        $this->buatJadwal($this->dokterA, 'Senin', '08:00:00', '12:00:00');
        $this->buatJadwal($this->dokterB, 'Selasa', '13:00:00', '16:00:00');

        $rows = $this->bacaXlsx(
            $this->actingAs($this->dokterA)->get(route('dokter.export.jadwal-periksa'))
        );

        $this->assertSame(['No', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Status'], $rows[0]);
        $this->assertCount(2, $rows, 'Hanya satu jadwal milik dokter A yang boleh muncul.');
        $this->assertSame('Senin', $rows[1][1]);
        $this->assertSame('08:00', $rows[1][2]);
        $this->assertSame('12:00', $rows[1][3]);

        $isi = collect($rows)->flatten()->implode(' ');
        $this->assertStringNotContainsString('Selasa', $isi, 'Jadwal dokter lain tidak boleh ikut.');
    }

    public function test_riwayat_export_only_contains_logged_in_doctor_patients(): void
    {
        $this->buatPeriksa($this->dokterA, 'Pasien Ayu', 165000);
        $this->buatPeriksa($this->dokterB, 'Pasien Bagus', 175000);

        $rows = $this->bacaXlsx(
            $this->actingAs($this->dokterA)->get(route('dokter.export.riwayat-pasien'))
        );

        $this->assertSame(
            ['No', 'Tanggal Periksa', 'No. Rekam Medis', 'Nama Pasien', 'Poli', 'Keluhan', 'Catatan Dokter', 'Total Biaya (Rp)'],
            $rows[0]
        );
        $this->assertCount(2, $rows, 'Hanya pemeriksaan dokter A yang boleh muncul.');
        $this->assertSame('Pasien Ayu', $rows[1][3]);
        $this->assertSame('Poli Umum', $rows[1][4]);
        $this->assertSame('Demam', $rows[1][5]);
        $this->assertSame('Istirahat 3 hari', $rows[1][6]);
        $this->assertSame(165000, (int) $rows[1][7]);

        $isi = collect($rows)->flatten()->implode(' ');
        $this->assertStringNotContainsString('Pasien Bagus', $isi, 'Pasien dokter lain tidak boleh ikut.');
    }

    public function test_exports_require_dokter_role(): void
    {
        $admin = User::create([
            'nama' => 'Admin Uji',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin)
            ->get(route('dokter.export.jadwal-periksa'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('dokter.export.riwayat-pasien'))
            ->assertForbidden();
    }

    public function test_exports_require_login(): void
    {
        $this->get(route('dokter.export.jadwal-periksa'))->assertRedirect(route('login'));
        $this->get(route('dokter.export.riwayat-pasien'))->assertRedirect(route('login'));
    }

    public function test_doctor_index_pages_show_export_button(): void
    {
        $this->actingAs($this->dokterA)
            ->get(route('jadwal-periksa.index'))
            ->assertSee('Export Excel');

        $this->actingAs($this->dokterA)
            ->get(route('riwayat-pasien.index'))
            ->assertSee('Export Excel');
    }

    public function test_export_does_not_leak_other_doctor_by_query_parameter(): void
    {
        // id dokter diambil dari sesi, jadi parameter apa pun diabaikan.
        $this->buatJadwal($this->dokterB, 'Rabu', '09:00:00', '11:00:00');

        $rows = $this->bacaXlsx(
            $this->actingAs($this->dokterA)
                ->get(route('dokter.export.jadwal-periksa', ['id_dokter' => $this->dokterB->id]))
        );

        $this->assertCount(1, $rows, 'Tanpa jadwal sendiri, hanya header yang tersisa.');
        $this->assertSame(['No', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Status'], $rows[0]);
    }
}
