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
use Tests\TestCase;

class PeriksaPasienStoreTest extends TestCase
{
    use RefreshDatabase;

    private User $dokter;

    private DaftarPoli $daftar;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokter = User::create([
            'nama' => 'dr. Test',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
        ]);

        $pasien = User::create([
            'nama' => 'Pasien Test',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'sakit demam',
            'no_antrian' => 1,
        ]);
    }

    public function test_store_saves_periksa_and_detail_periksa(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);
        $amoxicillin = Obat::create(['nama_obat' => 'Amoxicillin', 'kemasan' => 'Kapsul', 'harga' => 12000]);

        // Payload seperti yang dikirim form: id obat + jumlah per baris.
        $response = $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([
                ['id' => $paracetamol->id, 'jumlah' => 1],
                ['id' => $amoxicillin->id, 'jumlah' => 1],
            ]),
            'catatan' => 'Minum obat setelah makan',
        ]);

        $response->assertRedirect(route('periksa-pasien.index'));
        $response->assertSessionHas('success');

        $this->assertSame(1, Periksa::count());

        $periksa = Periksa::first();
        $this->assertSame($this->daftar->id, $periksa->id_daftar_poli);
        $this->assertSame('Minum obat setelah makan', $periksa->catatan);
        // 17000 subtotal obat + 150000 tarif tetap dari controller
        $this->assertSame(167000, $periksa->biaya_periksa);

        $this->assertSame(2, DetailPeriksa::where('id_periksa', $periksa->id)->count());
        $this->assertEqualsCanonicalizing(
            [$paracetamol->id, $amoxicillin->id],
            DetailPeriksa::where('id_periksa', $periksa->id)->pluck('id_obat')->all()
        );
    }

    public function test_store_accepts_empty_obat_list(): void
    {
        $response = $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => '[]',
        ]);

        $response->assertRedirect(route('periksa-pasien.index'));

        $periksa = Periksa::first();
        $this->assertNotNull($periksa);
        $this->assertSame(150000, $periksa->biaya_periksa);
        $this->assertSame(0, DetailPeriksa::count());
    }

    public function test_store_requires_obat_json(): void
    {
        $response = $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
        ]);

        $response->assertSessionHasErrors(['obat_json']);
        $this->assertSame(0, Periksa::count());
    }

    public function test_saved_periksa_flips_index_row_to_sudah_diperiksa(): void
    {
        $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => '[]',
        ]);

        $response = $this->actingAs($this->dokter)->get('/dokter/periksa-pasien');

        $response->assertStatus(200);
        $response->assertSee('Sudah Diperiksa');
        $response->assertDontSee(route('periksa-pasien.create', $this->daftar->id), false);
    }

    public function test_jumlah_multiplies_the_medicine_price(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);

        $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([['id' => $paracetamol->id, 'jumlah' => 3]]),
        ]);

        $periksa = Periksa::first();
        // 5000 x 3 = 15000 obat + 150000 jasa
        $this->assertSame(165000, $periksa->biaya_periksa);

        $detail = DetailPeriksa::where('id_periksa', $periksa->id)->first();
        $this->assertSame(3, $detail->jumlah);
        $this->assertSame(15000, $detail->subtotal());
    }

    public function test_jumlah_below_one_is_rejected(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);

        $response = $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([['id' => $paracetamol->id, 'jumlah' => 0]]),
        ]);

        $response->assertSessionHasErrors(['obat_json']);
        $this->assertSame(0, Periksa::count());
    }

    public function test_unknown_obat_id_is_rejected(): void
    {
        $response = $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([['id' => 999999, 'jumlah' => 1]]),
        ]);

        $response->assertSessionHasErrors(['obat_json']);
        $this->assertSame(0, Periksa::count());
    }

    public function test_legacy_obat_id_list_is_still_accepted_as_jumlah_one(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);

        $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([$paracetamol->id]),
        ]);

        $periksa = Periksa::first();
        $this->assertSame(155000, $periksa->biaya_periksa);
        $this->assertSame(1, DetailPeriksa::where('id_periksa', $periksa->id)->value('jumlah'));
    }

    public function test_duplicate_obat_ids_are_merged(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);

        $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([
                ['id' => $paracetamol->id, 'jumlah' => 2],
                ['id' => $paracetamol->id, 'jumlah' => 3],
            ]),
        ]);

        $periksa = Periksa::first();
        // 5000 x (2+3) = 25000 + 150000
        $this->assertSame(175000, $periksa->biaya_periksa);
        $this->assertSame(1, DetailPeriksa::where('id_periksa', $periksa->id)->count());
        $this->assertSame(5, DetailPeriksa::where('id_periksa', $periksa->id)->value('jumlah'));
    }

    public function test_forged_biaya_periksa_from_client_is_ignored(): void
    {
        $paracetamol = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Tablet', 'harga' => 5000]);

        $this->actingAs($this->dokter)->post('/dokter/periksa-pasien', [
            'id_daftar_poli' => $this->daftar->id,
            'obat_json' => json_encode([['id' => $paracetamol->id, 'jumlah' => 1]]),
            // Klien mencoba menurunkan tagihan lewat devtools.
            'biaya_periksa' => 1,
        ]);

        $this->assertSame(155000, Periksa::first()->biaya_periksa);
    }
}
