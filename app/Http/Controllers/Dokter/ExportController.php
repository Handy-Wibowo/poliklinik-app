<?php

namespace App\Http\Controllers\Dokter;

use App\Exports\JadwalPeriksaExport;
use App\Exports\RiwayatPasienExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export Excel untuk dokter. Data selalu dibatasi pada dokter yang login,
 * jadi id dokter diambil dari sesi, bukan dari parameter request.
 */
class ExportController extends Controller
{
    public function jadwalPeriksa(Request $request): StreamedResponse
    {
        return (new JadwalPeriksaExport((int) $request->user()->id))->download();
    }

    public function riwayatPasien(Request $request): StreamedResponse
    {
        return (new RiwayatPasienExport((int) $request->user()->id))->download();
    }
}
