<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\Periksa;
use App\Notifications\BuktiPembayaranDiunggah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Halaman Pembayaran untuk pasien: melihat tagihan hasil pemeriksaan dan
 * mengunggah bukti pembayaran.
 */
class PembayaranController extends Controller
{
    public const DISK_BUKTI = 'local';

    public const DIREKTORI_BUKTI = 'bukti-pembayaran';

    public function index(Request $request): View
    {
        $tagihans = Periksa::whereHas('daftarPoli', function ($query) use ($request) {
            $query->where('id_pasien', $request->user()->id);
        })
            ->with([
                'daftarPoli.jadwalPeriksa.dokter.poli',
                'detailPeriksas.obat',
            ])
            ->orderBy('tgl_periksa', 'desc')
            ->get();

        return view('pasien.pembayaran.index', compact('tagihans'));
    }

    public function upload(Request $request, Periksa $periksa): RedirectResponse
    {
        // Pasien hanya boleh mengunggah bukti untuk tagihannya sendiri.
        abort_unless(
            $periksa->daftarPoli?->id_pasien === $request->user()->id,
            403,
            'Tagihan ini bukan milik Anda.'
        );

        if ($periksa->status_pembayaran === Periksa::STATUS_LUNAS) {
            return redirect()
                ->route('pembayaran.index')
                ->with('error', 'Tagihan ini sudah lunas, bukti tidak dapat diubah.');
        }

        $request->validate([
            'bukti' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'bukti.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti.image' => 'Bukti pembayaran harus berupa gambar.',
            'bukti.mimes' => 'Format bukti harus JPG, JPEG, atau PNG.',
            'bukti.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        // Hapus bukti lama supaya tidak menumpuk saat mengunggah ulang.
        if ($periksa->bukti_pembayaran) {
            Storage::disk(self::DISK_BUKTI)->delete($periksa->bukti_pembayaran);
        }

        $path = $request->file('bukti')->store(self::DIREKTORI_BUKTI, self::DISK_BUKTI);

        $periksa->update([
            'bukti_pembayaran' => $path,
            'status_pembayaran' => Periksa::STATUS_MENUNGGU,
        ]);

        // Beri tahu dokter yang memeriksa, satu notifikasi per unggahan.
        $dokter = $periksa->daftarPoli?->jadwalPeriksa?->dokter;

        if ($dokter) {
            $dokter->notify(new BuktiPembayaranDiunggah($periksa));
        }

        return redirect()
            ->route('pembayaran.index')
            ->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
    }
}
