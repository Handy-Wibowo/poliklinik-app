<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * C5 — kolom stok pada obat harus bisa diisi, diubah, dan tampil di daftar.
 * Soal mewajibkan export Data Obat memuat kolom stok dan harga.
 */
class ObatStokTest extends TestCase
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

    public function test_index_shows_stok_column(): void
    {
        Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Strip',
            'harga' => 5000,
            'stok' => 42,
        ]);

        $this->actingAs($this->admin())
            ->get(route('obat.index'))
            ->assertOk()
            ->assertSee('Stok')
            ->assertSee('42');
    }

    public function test_store_saves_stok(): void
    {
        $this->actingAs($this->admin())->post(route('obat.store'), [
            'nama_obat' => 'Amoxicillin',
            'kemasan' => 'Strip',
            'harga' => 12000,
            'stok' => 15,
        ])->assertRedirect(route('obat.index'));

        $obat = Obat::where('nama_obat', 'Amoxicillin')->firstOrFail();
        $this->assertSame(15, (int) $obat->stok);
    }

    public function test_store_requires_stok(): void
    {
        $this->actingAs($this->admin())->post(route('obat.store'), [
            'nama_obat' => 'Tanpa Stok',
            'kemasan' => 'Strip',
            'harga' => 1000,
        ])->assertSessionHasErrors('stok');

        $this->assertSame(0, Obat::where('nama_obat', 'Tanpa Stok')->count());
    }

    public function test_store_rejects_negative_stok(): void
    {
        $this->actingAs($this->admin())->post(route('obat.store'), [
            'nama_obat' => 'Stok Negatif',
            'kemasan' => 'Strip',
            'harga' => 1000,
            'stok' => -3,
        ])->assertSessionHasErrors('stok');

        $this->assertSame(0, Obat::where('nama_obat', 'Stok Negatif')->count());
    }

    public function test_update_changes_stok(): void
    {
        $obat = Obat::create([
            'nama_obat' => 'OBH',
            'kemasan' => 'Botol',
            'harga' => 20000,
            'stok' => 3,
        ]);

        $this->actingAs($this->admin())->put(route('obat.update', $obat->id), [
            'nama_obat' => 'OBH',
            'kemasan' => 'Botol',
            'harga' => 20000,
            'stok' => 90,
        ])->assertRedirect(route('obat.index'));

        $this->assertSame(90, (int) $obat->fresh()->stok);
    }

    public function test_create_form_has_stok_input(): void
    {
        $this->actingAs($this->admin())
            ->get(route('obat.create'))
            ->assertOk()
            ->assertSee('name="stok"', false);
    }

    public function test_edit_form_is_prefilled_with_stok(): void
    {
        $obat = Obat::create([
            'nama_obat' => 'Antasida',
            'kemasan' => 'Strip',
            'harga' => 8000,
            'stok' => 27,
        ]);

        $this->actingAs($this->admin())
            ->get(route('obat.edit', $obat->id))
            ->assertOk()
            ->assertSee('name="stok"', false)
            ->assertSee('value="27"', false);
    }

    public function test_new_obat_defaults_to_zero_stok_when_column_omitted(): void
    {
        // Migrasi memberi default 0, jadi baris lama tetap valid.
        $obat = Obat::create([
            'nama_obat' => 'Tanpa Kolom Stok',
            'kemasan' => 'Strip',
            'harga' => 1000,
        ]);

        $this->assertSame(0, (int) $obat->fresh()->stok);
    }
}
