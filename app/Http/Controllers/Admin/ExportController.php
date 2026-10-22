<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export Excel untuk data admin. Rute berada di prefix /admin/export/... agar
 * tidak bertabrakan dengan route resource (mis. admin/dokter/{dokter}).
 */
class ExportController extends Controller
{
    public function dokter(): StreamedResponse
    {
        return (new DokterExport())->download();
    }

    public function pasien(): StreamedResponse
    {
        return (new PasienExport())->download();
    }

    public function obat(): StreamedResponse
    {
        return (new ObatExport())->download();
    }
}
