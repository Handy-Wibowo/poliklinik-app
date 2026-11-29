<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat pendaftaran poli milik pasien yang sedang login.
 */
class RiwayatPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $daftarPolis = DaftarPoli::query()
            ->with([
                'jadwalPeriksa.dokter.poli',
                'periksas.detailPeriksas.obat',
            ])
            ->where('id_pasien', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('pasien.riwayat-pendaftaran.index', compact('daftarPolis'));
    }

    public function show(Request $request, string $id): View
    {
        $daftarPoli = DaftarPoli::query()
            ->with([
                'jadwalPeriksa.dokter.poli',
                'periksas.detailPeriksas.obat',
            ])
            ->where('id_pasien', $request->user()->id)
            ->findOrFail($id);

        $periksa = $daftarPoli->periksas->first();

        return view('pasien.riwayat-pendaftaran.show', compact('daftarPoli', 'periksa'));
    }
}
