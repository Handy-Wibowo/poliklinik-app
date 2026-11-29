<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menghapus poli tidak boleh ikut menghapus akun dokter yang terhubung,
 * karena users.id_poli memakai ON DELETE CASCADE.
 */
class AdminPoliDeleteGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin Test',
            'role' => 'admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
        ]);
    }

    private function dokter(string $email, Poli $poli): User
    {
        return User::create([
            'nama' => 'dr. Uji',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_poli_with_dokter_cannot_be_deleted(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Gigi', 'keterangan' => null]);
        $dokter = $this->dokter('dokter@test.local', $poli);

        $response = $this->actingAs($this->admin)->delete(route('polis.destroy', $poli->id));

        $response->assertRedirect(route('polis.index'));
        $response->assertSessionHas('error');

        $this->assertNotNull(Poli::find($poli->id));
        $this->assertNotNull(User::find($dokter->id));
    }

    public function test_unused_poli_can_be_deleted(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Kosong', 'keterangan' => null]);

        $response = $this->actingAs($this->admin)->delete(route('polis.destroy', $poli->id));

        $response->assertRedirect(route('polis.index'));
        $response->assertSessionHas('success');

        $this->assertNull(Poli::find($poli->id));
    }

    public function test_dokter_account_survives_poli_delete_attempt(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Anak', 'keterangan' => null]);
        $dokter = $this->dokter('dokter2@test.local', $poli);

        $this->actingAs($this->admin)->delete(route('polis.destroy', $poli->id));

        $this->assertSame(1, User::where('id', $dokter->id)->count());
        $this->assertSame($poli->id, User::find($dokter->id)->id_poli);
    }
}
