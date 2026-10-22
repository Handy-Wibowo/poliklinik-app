<?php

namespace Tests\Feature;

use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * C3 — edit/update/destroy jadwal periksa hanya untuk jadwal milik dokter
 * yang sedang login.
 */
class JadwalPeriksaScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $dokterA;

    private User $dokterB;

    private JadwalPeriksa $jadwalB;

    protected function setUp(): void
    {
        parent::setUp();

        $poli = Poli::create(['nama_poli' => 'Poli Umum', 'keterangan' => null]);

        $this->dokterA = User::create([
            'nama' => 'dr. A',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter.a@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->dokterB = User::create([
            'nama' => 'dr. B',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'email' => 'dokter.b@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->jadwalB = JadwalPeriksa::create([
            'id_dokter' => $this->dokterB->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
    }

    public function test_edit_rejects_schedule_owned_by_another_doctor(): void
    {
        $this->actingAs($this->dokterA)
            ->get(route('jadwal-periksa.edit', $this->jadwalB->id))
            ->assertNotFound();
    }

    public function test_update_rejects_schedule_owned_by_another_doctor(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->put(route('jadwal-periksa.update', $this->jadwalB->id), [
                'hari' => 'Rabu',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]);

        $response->assertNotFound();
        $this->assertSame('Senin', $this->jadwalB->fresh()->hari, 'Jadwal dokter lain tidak boleh berubah.');
    }

    public function test_destroy_rejects_schedule_owned_by_another_doctor(): void
    {
        $response = $this->actingAs($this->dokterA)
            ->delete(route('jadwal-periksa.destroy', $this->jadwalB->id));

        $response->assertNotFound();
        $this->assertDatabaseHas('jadwal_periksa', ['id' => $this->jadwalB->id]);
    }

    public function test_edit_allows_own_schedule(): void
    {
        $jadwalA = JadwalPeriksa::create([
            'id_dokter' => $this->dokterA->id,
            'hari' => 'Kamis',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->actingAs($this->dokterA)
            ->get(route('jadwal-periksa.edit', $jadwalA->id))
            ->assertOk();
    }

    public function test_update_allows_own_schedule(): void
    {
        $jadwalA = JadwalPeriksa::create([
            'id_dokter' => $this->dokterA->id,
            'hari' => 'Kamis',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->actingAs($this->dokterA)
            ->put(route('jadwal-periksa.update', $jadwalA->id), [
                'hari' => 'Jumat',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ])
            ->assertRedirect(route('jadwal-periksa.index'));

        $this->assertSame('Jumat', $jadwalA->fresh()->hari);
    }

    public function test_destroy_allows_own_schedule(): void
    {
        $jadwalA = JadwalPeriksa::create([
            'id_dokter' => $this->dokterA->id,
            'hari' => 'Sabtu',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->actingAs($this->dokterA)
            ->delete(route('jadwal-periksa.destroy', $jadwalA->id))
            ->assertRedirect(route('jadwal-periksa.index'));

        $this->assertDatabaseMissing('jadwal_periksa', ['id' => $jadwalA->id]);
    }
}
