<?php

namespace App\Http\Controllers\Admin;

use App\Events\AntrianDiperbarui;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Pasien\PembayaranController as PembayaranPasienController;
use App\Models\DaftarPoli;
use App\Models\Periksa;
use App\Notifications\PembayaranLunas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Verifikasi pembayaran oleh admin: melihat tagihan yang menunggu, membuka
 * bukti yang diunggah pasien, lalu menandainya lunas.
 */
class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'menunggu');

        $tagihans = Periksa::with([
            'daftarPoli.pasien',
            'daftarPoli.jadwalPeriksa.dokter.poli',
        ])
            ->when($status !== 'semua', fn ($query) => $query->where('status_pembayaran', $status))
            ->orderBy('tgl_periksa', 'desc')
            ->get();

        $jumlahMenunggu = Periksa::where('status_pembayaran', Periksa::STATUS_MENUNGGU)->count();

        return view('admin.pembayaran.index', compact('tagihans', 'status', 'jumlahMenunggu'));
    }

    /**
     * Kirim berkas bukti dari disk lokal lewat route ber-otorisasi, sehingga
     * tidak perlu symlink public/storage.
     */
    public function bukti(Periksa $periksa): StreamedResponse
    {
        $path = $periksa->bukti_pembayaran;

        abort_if(blank($path), 404, 'Tagihan ini belum memiliki bukti pembayaran.');
        abort_unless(
            Storage::disk(PembayaranPasienController::DISK_BUKTI)->exists($path),
            404,
            'Berkas bukti pembayaran tidak ditemukan.'
        );

        return Storage::disk(PembayaranPasienController::DISK_BUKTI)
            ->response($path);
    }

    public function verifikasi(Request $request, Periksa $periksa): RedirectResponse
    {
        if ($periksa->status_pembayaran === Periksa::STATUS_LUNAS) {
            return redirect()
                ->route('admin.pembayaran.index')
                ->with('message', 'Tagihan ini sudah lunas.')
                ->with('type', 'success');
        }

        abort_if(blank($periksa->bukti_pembayaran), 422, 'Bukti pembayaran belum diunggah.');

        $periksa->update([
            'status_pembayaran' => Periksa::STATUS_LUNAS,
            'diverifikasi_pada' => now(),
            'diverifikasi_oleh' => Auth::id(),
        ]);

        // Pembayaran lunas menutup kunjungan: pendaftaran menjadi selesai
        // sehingga pasien boleh mendaftar lagi.
        $daftarPoli = $periksa->daftarPoli;
        $daftarPoli?->update(['status' => DaftarPoli::STATUS_SELESAI]);

        $this->siarkanAntrian($daftarPoli);

        // Satu kejadian verifikasi = tepat satu notifikasi untuk pasien.
        $pasien = $periksa->daftarPoli?->pasien;

        if ($pasien) {
            $pasien->notify(new PembayaranLunas($periksa));
        }

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('message', 'Pembayaran berhasil diverifikasi.')
            ->with('type', 'success');
    }

    /**
     * Siarkan nomor antrian terbaru; kegagalan broadcast tidak boleh
     * membatalkan verifikasi yang sudah tersimpan.
     */
    private function siarkanAntrian(?DaftarPoli $daftarPoli): void
    {
        $jadwal = $daftarPoli?->jadwalPeriksa;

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
}
