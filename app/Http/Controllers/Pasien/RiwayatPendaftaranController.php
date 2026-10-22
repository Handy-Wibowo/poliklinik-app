<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat pendaftaran poli milik pasien (PDF §C.3).
 *
 * Satu query dengan eager loading; tidak ada query per baris.
 */
class RiwayatPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $riwayats = DaftarPoli::with([
            'jadwalPeriksa.dokter.poli',
            'periksas',
        ])
            ->where('id_pasien', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(15);

        return view('pasien.riwayat-pendaftaran.index', compact('riwayats'));
    }

    /**
     * Detail satu pendaftaran yang sudah diperiksa.
     *
     * Pendaftaran milik pasien lain menghasilkan 404, bukan 403, supaya
     * keberadaan data pasien lain tidak terbocorkan.
     */
    public function show(Request $request, int $id): View
    {
        $riwayat = DaftarPoli::with([
            'jadwalPeriksa.dokter.poli',
            'periksas.detailPeriksas.obat',
        ])
            ->where('id_pasien', $request->user()->id)
            ->findOrFail($id);

        return view('pasien.riwayat-pendaftaran.show', compact('riwayat'));
    }
}
