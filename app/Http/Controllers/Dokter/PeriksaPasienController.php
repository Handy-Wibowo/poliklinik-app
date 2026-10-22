<?php

namespace App\Http\Controllers\Dokter;

use App\Events\AntrianDiperbarui;
use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PeriksaPasienController extends Controller
{
    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $daftarPoli = $this->daftarPoliMilikDokter($id);

        $obats = Obat::all();

        return view('dokter.periksa-pasien.create', [
            'obats' => $obats,
            'id' => $daftarPoli->id,
            'daftarPoli' => $daftarPoli,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_daftar_poli' => 'required|integer',
            'obat_json' => 'required',
            'catatan' => 'nullable|string',
            'biaya_periksa' => 'required|integer',
        ]);

        // Pendaftaran harus milik dokter yang sedang login. Tanpa ini dokter A
        // bisa menyimpan pemeriksaan atas pendaftaran milik dokter B.
        $daftarPoli = $this->daftarPoliMilikDokter($request->id_daftar_poli);

        $obatIds = json_decode($request->obat_json, true);

        $periksa = DB::transaction(function () use ($daftarPoli, $request, $obatIds) {
            $periksa = Periksa::create([
                'id_daftar_poli' => $daftarPoli->id,
                'tgl_periksa' => now(),
                'catatan' => $request->catatan,
                'biaya_periksa' => $request->biaya_periksa + 150000,
            ]);

            if (is_array($obatIds)) {
                foreach ($obatIds as $idObat) {
                    DetailPeriksa::create([
                        'id_periksa' => $periksa->id,
                        'id_obat' => $idObat,
                    ]);
                }
            }

            // Pasien sudah dipanggil dan diperiksa: nomor antrian ini menjadi
            // nomor yang sedang dilayani pada jadwal tersebut.
            $daftarPoli->update(['status' => DaftarPoli::STATUS_DIPERIKSA]);

            return $periksa;
        });

        $this->siarkanAntrian($daftarPoli);

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }

    /**
     * Siarkan nomor antrian terbaru untuk jadwal pendaftaran ini.
     *
     * Dipisah supaya kegagalan broadcast (mis. Reverb belum dijalankan) tidak
     * membatalkan penyimpanan pemeriksaan yang sudah tersimpan.
     */
    private function siarkanAntrian(DaftarPoli $daftarPoli): void
    {
        $jadwal = $daftarPoli->jadwalPeriksa;

        if (! $jadwal) {
            return;
        }

        try {
            AntrianDiperbarui::dispatch(
                $jadwal->id,
                $jadwal->dokter?->id_poli,
                $jadwal->fresh()->nomorDilayani(),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Ambil pendaftaran poli yang jadwalnya milik dokter yang sedang login.
     * Menghasilkan 404 bila pendaftaran tidak ada atau milik dokter lain,
     * sehingga keberadaan data dokter lain tidak ikut terbocorkan.
     */
    private function daftarPoliMilikDokter($id): DaftarPoli
    {
        return DaftarPoli::whereKey($id)
            ->whereHas('jadwalPeriksa', function ($query) {
                $query->where('id_dokter', Auth::id());
            })
            ->firstOrFail();
    }
}
