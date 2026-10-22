<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeriksaPasienViewTest extends TestCase
{
    use RefreshDatabase;

    private User $dokter;

    private User $pasien;

    private JadwalPeriksa $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create([
            'nama_poli' => 'Poli Umum',
            'keterangan' => 'Pemeriksaan umum',
        ]);

        // UserFactory masih memakai kolom `name` yang tidak ada di tabel users
        // (kolomnya `nama`, dan `role` wajib), jadi dibuat manual.
        $this->dokter = User::create([
            'nama' => 'dr. Test',
            'alamat' => 'Jl. Test 1',
            'no_ktp' => '3171000000000001',
            'no_hp' => '081200000001',
            'no_rm' => 'RM-001',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->pasien = User::create([
            'nama' => 'Pasien Test',
            'alamat' => 'Jl. Test 2',
            'no_ktp' => '3171000000000002',
            'no_hp' => '081200000002',
            'no_rm' => 'RM-002',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    private function daftarPoli(string $keluhan, int $noAntrian): DaftarPoli
    {
        return DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => $keluhan,
            'no_antrian' => $noAntrian,
        ]);
    }

    /**
     * Ambil HTML satu baris <tr> yang memuat teks tertentu, agar assertion
     * benar-benar terikat ke baris itu dan bukan ke seluruh halaman.
     */
    private function rowContaining(string $html, string $needle): string
    {
        preg_match_all('#<tr\b.*?</tr>#s', $html, $matches);

        foreach ($matches[0] as $row) {
            if (str_contains($row, $needle)) {
                return $row;
            }
        }

        $this->fail("Tidak ada baris tabel yang memuat [{$needle}].");
    }

    /**
     * Isi <td> pertama sebuah baris, sudah di-trim. Blade menaruh {{ }} pada
     * barisnya sendiri, jadi isi sel mengandung spasi dan baris baru.
     */
    private function firstCell(string $row): string
    {
        preg_match('#<td\b[^>]*>(.*?)</td>#s', $row, $cell);

        return trim(preg_replace('#<[^>]+>#', '', $cell[1] ?? ''));
    }

    public function test_index_lists_patients_with_periksa_status(): void
    {
        // Baris milik dokter lain, supaya id daftar_poli bergeser dan kolom ID
        // tidak bisa lolos hanya karena kebetulan sama dengan nomor urut.
        $dokterLain = User::create([
            'nama' => 'dr. Lain',
            'role' => 'dokter',
            'email' => 'dokter.lain@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwalLain = JadwalPeriksa::create([
            'id_dokter' => $dokterLain->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        DaftarPoli::create([
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $jadwalLain->id,
            'keluhan' => 'pasien dokter lain',
            'no_antrian' => 1,
        ]);

        $sudahDiperiksa = $this->daftarPoli('sakit demam', 1);
        $belumDiperiksa = $this->daftarPoli('sakit kepala', 2);

        // id sengaja tidak sama dengan nomor urut baris (2 dan 3 vs 1 dan 2).
        $this->assertSame(2, $sudahDiperiksa->id);
        $this->assertSame(3, $belumDiperiksa->id);

        Periksa::create([
            'id_daftar_poli' => $sudahDiperiksa->id,
            'tgl_periksa' => now(),
            'catatan' => 'Banyak istirahat',
            'biaya_periksa' => 150000,
        ]);

        $response = $this->actingAs($this->dokter)->get('/dokter/periksa-pasien');

        $response->assertStatus(200);

        // Kolom tabel sesuai panduan
        $response->assertSeeInOrder(['ID', 'Pasien', 'Keluhan', 'No. Antrian', 'Aksi']);

        $html = $response->getContent();

        // Pasien dokter lain tidak boleh ikut tampil
        $this->assertStringNotContainsString('pasien dokter lain', $html);

        // Baris yang sudah diperiksa: kolom ID berisi id daftar_poli, badge tampil,
        // dan tidak ada tautan "Periksa" di baris itu.
        $rowSudah = $this->rowContaining($html, 'sakit demam');
        $this->assertSame((string) $sudahDiperiksa->id, $this->firstCell($rowSudah));
        $this->assertStringContainsString('Sudah Diperiksa', $rowSudah);
        $this->assertStringNotContainsString('periksa-pasien/'.$sudahDiperiksa->id, $rowSudah);
        $this->assertStringNotContainsString('fa-stethoscope', $rowSudah);

        // Baris yang belum diperiksa: tombol Periksa menuju halaman create-nya,
        // dan badge "Sudah Diperiksa" tidak muncul di baris itu.
        $rowBelum = $this->rowContaining($html, 'sakit kepala');
        $this->assertSame((string) $belumDiperiksa->id, $this->firstCell($rowBelum));
        $this->assertStringContainsString('Periksa', $rowBelum);
        $this->assertStringContainsString(
            route('periksa-pasien.create', $belumDiperiksa->id),
            $rowBelum
        );
        $this->assertStringNotContainsString('Sudah Diperiksa', $rowBelum);
    }

    public function test_index_shows_empty_state_when_doctor_has_no_patients(): void
    {
        $response = $this->actingAs($this->dokter)->get('/dokter/periksa-pasien');

        $response->assertStatus(200);
        $response->assertSee('Belum ada pasien untuk diperiksa');
    }

    public function test_create_page_renders_examination_form(): void
    {
        $daftar = $this->daftarPoli('sakit demam', 1);

        Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Tablet 500mg',
            'harga' => 5000,
        ]);

        $response = $this->actingAs($this->dokter)
            ->get(route('periksa-pasien.create', $daftar->id));

        $response->assertStatus(200);
        $response->assertSee('Periksa Pasien');

        // Label form sesuai panduan
        $response->assertSee('Pilih Obat');
        $response->assertSee('Obat Terpilih');
        $response->assertSee('Subtotal Obat');
        $response->assertSee('Catatan');
        $response->assertSee('Simpan');
        $response->assertSee('Batal');

        // Data obat dari database masuk ke option select, lengkap dengan harga
        // yang dipakai JavaScript untuk menghitung total.
        $response->assertSee('Paracetamol');
        $response->assertSee('data-harga="5000"', false);

        // Field yang dibutuhkan store(): biaya dihitung server, jadi tidak ada
        // lagi input biaya_periksa dari klien.
        $response->assertSee('name="obat_json"', false);
        $response->assertDontSee('name="biaya_periksa"', false);
        $response->assertSee('name="id_daftar_poli"', false);
        $response->assertSee('name="catatan"', false);
        $response->assertSee('value="'.$daftar->id.'"', false);

        // Script penghitung total + input jumlah ikut terkirim ke layout
        $response->assertSee('totalHarga', false);
        $response->assertSee('data-jumlah-id', false);
    }

    public function test_create_page_lists_every_obat_from_database(): void
    {
        $daftar = $this->daftarPoli('sakit demam', 1);

        Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);
        Obat::create(['nama_obat' => 'Amoxicillin', 'kemasan' => 'Kapsul', 'harga' => 12000]);

        $response = $this->actingAs($this->dokter)
            ->get(route('periksa-pasien.create', $daftar->id));

        $response->assertStatus(200);

        $html = $response->getContent();

        preg_match_all('#<option value="\d+"[^>]*data-harga="(\d+)"[^>]*>(.*?)</option>#s', $html, $options, PREG_SET_ORDER);

        $this->assertCount(2, $options);
        $this->assertStringContainsString('Paracetamol', $options[0][2]);
        $this->assertSame('5000', $options[0][1]);
        $this->assertStringContainsString('Amoxicillin', $options[1][2]);
        $this->assertSame('12000', $options[1][1]);
    }
}
