<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * C6 — export Excel untuk data admin: dokter, pasien, obat (wajib memuat
 * kolom stok dan harga sesuai soal).
 *
 * Berkas hasil unduhan dibaca ulang dengan PhpSpreadsheet supaya yang diuji
 * benar-benar isi spreadsheet, bukan hanya header HTTP.
 */
class AdminExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'nama' => 'Admin Uji',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * Simpan respons unduhan ke berkas sementara lalu baca isinya.
     *
     * @return array<int, array<int, mixed>> baris-baris sheet pertama
     */
    private function bacaXlsx(\Illuminate\Testing\TestResponse $response): array
    {
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->toArray();

        @unlink($path);

        return $rows;
    }

    private function isiData(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        User::create([
            'nama' => 'dr. Ayu',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'no_ktp' => '1111222233334444',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati 1',
            'email' => 'dokter.ayu@test.local',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'nama' => 'Budi Santoso',
            'role' => 'pasien',
            'no_rm' => '202610-901',
            'no_ktp' => '5555666677778888',
            'no_hp' => '081298765432',
            'alamat' => 'Jl. Kenanga 2',
            'email' => 'budi@test.local',
            'password' => Hash::make('password'),
        ]);

        Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Strip',
            'harga' => 5000,
            'stok' => 120,
        ]);
    }

    public function test_export_dokter_downloads_xlsx_with_data(): void
    {
        $this->isiData();

        $response = $this->actingAs($this->admin())->get(route('admin.export.dokter'));

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        $rows = $this->bacaXlsx($response);

        $this->assertSame(
            ['No', 'Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'Poli'],
            $rows[0]
        );
        $this->assertSame('dr. Ayu', $rows[1][1]);
        $this->assertSame('Poli Umum', $rows[1][6]);
        $this->assertCount(2, $rows);
    }

    public function test_export_pasien_downloads_xlsx_with_data(): void
    {
        $this->isiData();

        $rows = $this->bacaXlsx(
            $this->actingAs($this->admin())->get(route('admin.export.pasien'))
        );

        $this->assertSame(
            ['No', 'No. Rekam Medis', 'Nama Pasien', 'Email', 'No. KTP', 'No. HP', 'Alamat'],
            $rows[0]
        );
        $this->assertSame('202610-901', $rows[1][1]);
        $this->assertSame('Budi Santoso', $rows[1][2]);
        $this->assertCount(2, $rows);
    }

    public function test_export_obat_includes_stok_and_harga_columns(): void
    {
        $this->isiData();

        $rows = $this->bacaXlsx(
            $this->actingAs($this->admin())->get(route('admin.export.obat'))
        );

        $this->assertSame(['No', 'Nama Obat', 'Kemasan', 'Harga (Rp)', 'Stok'], $rows[0]);
        $this->assertSame('Paracetamol', $rows[1][1]);
        $this->assertSame(5000, (int) $rows[1][3]);
        $this->assertSame(120, (int) $rows[1][4]);
        $this->assertCount(2, $rows);
    }

    public function test_export_requires_admin_role(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $pasien = User::create([
            'nama' => 'Pasien Uji',
            'role' => 'pasien',
            'id_poli' => $poli->id,
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($pasien)
            ->get(route('admin.export.dokter'))
            ->assertForbidden();
    }

    public function test_export_requires_login(): void
    {
        $this->get(route('admin.export.obat'))->assertRedirect(route('login'));
    }

    public function test_index_pages_show_export_button(): void
    {
        $this->isiData();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('dokter.index'))->assertSee('Export Excel');
        $this->actingAs($admin)->get(route('pasien.index'))->assertSee('Export Excel');
        $this->actingAs($admin)->get(route('obat.index'))->assertSee('Export Excel');
    }
}
