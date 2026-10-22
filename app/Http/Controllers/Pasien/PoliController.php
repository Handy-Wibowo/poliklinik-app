<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PoliController extends Controller
{
    public function get()
    {
        $user = Auth::user();

        // PDF §C.1: satu pasien hanya boleh punya satu pendaftaran aktif.
        // Bila sudah ada, form pendaftaran ditutup dan diganti ringkasan
        // antrian yang sedang berjalan, supaya pasien tidak mengisi form
        // yang pasti akan ditolak saat submit.
        $antrianAktif = DaftarPoli::with(['jadwalPeriksa.dokter.poli'])
            ->where('id_pasien', $user->id)
            ->whereIn('status', [DaftarPoli::STATUS_MENUNGGU, DaftarPoli::STATUS_DIPERIKSA])
            ->orderByDesc('id')
            ->first();

        $polis = Poli::all();
        $jadwal = JadwalPeriksa::with('dokter', 'dokter.poli')->get();

        return view('pasien.poli.index', [
            'user' => $user,
            'polis' => $polis,
            'jadwals' => $jadwal,
            'antrianAktif' => $antrianAktif,
        ]);
    }

    public function submit(Request $request)
    {
        $request->validate([
            'id_poli' => 'required|exists:poli,id',
            'id_jadwal' => 'required|exists:jadwal_periksa,id',
            'keluhan' => 'nullable|string',
        ]);

        // Jadwal yang dipilih harus milik dokter yang bertugas di poli terpilih.
        // Tanpa ini, pasien bisa mendaftar ke Poli Anak dengan jadwal dokter Poli Gigi.
        $jadwal = JadwalPeriksa::with('dokter')->findOrFail($request->id_jadwal);

        if ((int) $jadwal->dokter?->id_poli !== (int) $request->id_poli) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'id_jadwal' => 'Jadwal yang dipilih bukan milik dokter pada poli tersebut.',
                ]);
        }

        $pasienId = Auth::id();

        // Aturan PDF §C.1: pasien tidak boleh punya dua pendaftaran aktif
        // sekaligus. Aktif = masih menunggu atau sedang diperiksa.
        $sudahAktif = DaftarPoli::where('id_pasien', $pasienId)
            ->whereIn('status', [DaftarPoli::STATUS_MENUNGGU, DaftarPoli::STATUS_DIPERIKSA])
            ->exists();

        if ($sudahAktif) {
            return redirect()
                ->back()
                ->with('message', 'Anda masih memiliki pendaftaran yang belum selesai.')
                ->with('type', 'error');
        }

        DaftarPoli::create([
            'id_pasien' => $pasienId,
            'id_jadwal' => $request->id_jadwal,
            'keluhan' => $request->keluhan,
            'no_antrian' => $this->nomorAntrianBerikutnya((int) $request->id_jadwal),
            'status' => DaftarPoli::STATUS_MENUNGGU,
        ]);

        return redirect()
            ->back()
            ->with('message', 'Berhasil Mendaftar ke Poli')
            ->with('type', 'success');
    }

    /**
     * Nomor antrian berikutnya untuk satu jadwal.
     *
     * Memakai MAX(no_antrian)+1 di dalam transaksi dengan lock, bukan count(),
     * supaya dua pendaftar bersamaan tidak mendapat nomor yang sama dan nomor
     * tidak dipakai ulang setelah ada baris yang dihapus.
     */
    private function nomorAntrianBerikutnya(int $idJadwal): int
    {
        return DB::transaction(function () use ($idJadwal) {
            $terakhir = DaftarPoli::where('id_jadwal', $idJadwal)
                ->lockForUpdate()
                ->max('no_antrian');

            return (int) $terakhir + 1;
        });
    }
}
