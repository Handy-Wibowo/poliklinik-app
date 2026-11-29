<?php

namespace Tests\Feature;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class AdminExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->admin = User::create([
            'nama' => 'Admin Test',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'nama' => 'dr. Lengkap',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter@test.local',
            'password' => Hash::make('password'),
            'no_ktp' => '123456',
            'no_hp' => '0812',
            'alamat' => 'Jl. Test No. 1',
        ]);

        User::create([
            'nama' => 'Pasien Lengkap',
            'role' => 'pasien',
            'email' => 'pasien@test.local',
            'password' => Hash::make('password'),
            'no_rm' => '202609-001',
            'no_ktp' => '654321',
            'no_hp' => '0856',
            'alamat' => 'Jl. Pasien No. 2',
        ]);

        Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Strip 10', 'harga' => 5000, 'stok' => 42]);
    }

    public function test_excel_exports_download_with_data(): void
    {
        Excel::fake();

        $this->actingAs($this->admin)->get(route('admin.export.dokter.excel'))
            ->assertOk();
        Excel::assertDownloaded('data-dokter.xlsx');

        $this->actingAs($this->admin)->get(route('admin.export.pasien.excel'))
            ->assertOk();
        Excel::assertDownloaded('data-pasien.xlsx');

        $this->actingAs($this->admin)->get(route('admin.export.obat.excel'))
            ->assertOk();
        Excel::assertDownloaded('data-obat.xlsx');
    }

    public function test_excel_export_content_contains_headings_and_data(): void
    {
        $export = new DokterExport;
        $rows = $export->collection();
        $this->assertEquals(['Nama', 'Email', 'No KTP', 'No HP', 'Alamat', 'Poli'], $rows->first());
        $this->assertContains('dr. Lengkap', $rows->get(1));
        $this->assertContains('Poli Umum', $rows->get(1));

        $pasien = (new PasienExport)->collection();
        $this->assertEquals(['Nama', 'Email', 'No RM', 'No KTP', 'No HP', 'Alamat'], $pasien->first());

        $obat = (new ObatExport)->collection();
        $this->assertEquals(['Nama Obat', 'Kemasan', 'Harga', 'Stok'], $obat->first());
        $this->assertContains('Paracetamol', $obat->get(1));
        $this->assertContains(42, $obat->get(1));
        $this->assertContains(5000, $obat->get(1));
    }

    public function test_pdf_exports_download(): void
    {
        $this->actingAs($this->admin)->get(route('admin.export.dokter.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->admin)->get(route('admin.export.pasien.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->admin)->get(route('admin.export.obat.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_exports_require_admin_role(): void
    {
        $dokter = User::create([
            'nama' => 'dr. Bukan Admin',
            'role' => 'dokter',
            'email' => 'dokter2@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($dokter)->get(route('admin.export.dokter.excel'))
            ->assertForbidden();

        $this->get(route('admin.export.pasien.pdf'))
            ->assertStatus(403);
    }

    public function test_obat_stok_is_stored_and_updated(): void
    {
        $obat = Obat::first();

        $this->assertEquals(42, (int) $obat->stok);

        $obat->update(['stok' => 99]);

        $this->assertEquals(99, (int) $obat->fresh()->stok);
    }
}
