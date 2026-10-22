<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard pasien (PDF §C.1).
 *
 * Menampilkan banner antrian aktif milik pasien (bila ada) dan tabel seluruh
 * jadwal poli beserta nomor yang sedang dilayani pada masing-masing jadwal.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $pasienId = $request->user()->id;

        // Pendaftaran aktif: masih menunggu atau sedang diperiksa.
        $antrianAktif = DaftarPoli::with(['jadwalPeriksa.dokter.poli', 'periksas'])
            ->where('id_pasien', $pasienId)
            ->whereIn('status', [DaftarPoli::STATUS_MENUNGGU, DaftarPoli::STATUS_DIPERIKSA])
            ->orderByDesc('id')
            ->first();

        // Tabel jadwal: satu query dengan eager load, lalu nomor dilayani
        // dihitung per jadwal tanpa query tambahan per baris.
        $jadwals = JadwalPeriksa::with(['dokter.poli'])
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $nomorDilayani = $this->nomorDilayaniPerJadwal();

        return view('pasien.dashboard', [
            'antrianAktif' => $antrianAktif,
            'jadwals' => $jadwals,
            'nomorDilayani' => $nomorDilayani,
        ]);
    }

    /**
     * Nomor antrian yang sedang dilayani untuk setiap jadwal, dalam satu query.
     *
     * @return array<int, int> id_jadwal => nomor
     */
    private function nomorDilayaniPerJadwal(): array
    {
        return DaftarPoli::query()
            ->selectRaw('id_jadwal, MAX(no_antrian) as nomor')
            ->whereIn('status', [DaftarPoli::STATUS_DIPERIKSA, DaftarPoli::STATUS_SELESAI])
            ->groupBy('id_jadwal')
            ->pluck('nomor', 'id_jadwal')
            ->map(fn ($nomor) => (int) $nomor)
            ->all();
    }
}
