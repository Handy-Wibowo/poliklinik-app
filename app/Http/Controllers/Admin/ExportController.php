<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function dokterExcel(): BinaryFileResponse
    {
        return Excel::download(new DokterExport, 'data-dokter.xlsx');
    }

    public function dokterPdf(): Response
    {
        $dokters = User::query()->with('poli')->where('role', 'dokter')->orderBy('nama')->get();

        $pdf = Pdf::loadView('exports.dokter', compact('dokters'));

        return $pdf->download('data-dokter.pdf');
    }

    public function pasienExcel(): BinaryFileResponse
    {
        return Excel::download(new PasienExport, 'data-pasien.xlsx');
    }

    public function pasienPdf(): Response
    {
        $pasiens = User::query()->with('poli')->where('role', 'pasien')->orderBy('nama')->get();

        $pdf = Pdf::loadView('exports.pasien', compact('pasiens'));

        return $pdf->download('data-pasien.pdf');
    }

    public function obatExcel(): BinaryFileResponse
    {
        return Excel::download(new ObatExport, 'data-obat.xlsx');
    }

    public function obatPdf(): Response
    {
        $obats = Obat::query()->orderBy('nama_obat')->get();

        $pdf = Pdf::loadView('exports.obat', compact('obats'));

        return $pdf->download('data-obat.pdf');
    }
}
