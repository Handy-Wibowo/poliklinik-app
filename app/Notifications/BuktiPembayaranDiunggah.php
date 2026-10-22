<?php

namespace App\Notifications;

use App\Models\Periksa;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk dokter ketika pasien yang ia periksa mengunggah bukti
 * pembayaran.
 *
 * Memakai channel database dan TIDAK di-queue, sehingga satu kejadian
 * menghasilkan tepat satu baris notifikasi tanpa perlu queue worker.
 */
class BuktiPembayaranDiunggah extends Notification
{
    public function __construct(private readonly Periksa $periksa)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $pasien = $this->periksa->daftarPoli?->pasien;

        return [
            'tipe' => 'bukti_pembayaran_diunggah',
            'judul' => 'Bukti Pembayaran Baru',
            'pesan' => 'Pasien '.($pasien->nama ?? 'Anda periksa')
                .' telah mengunggah bukti pembayaran'
                .' sebesar Rp '.number_format((int) $this->periksa->biaya_periksa, 0, ',', '.').'.',
            'id_periksa' => $this->periksa->id,
            'url' => route('riwayat-pasien.index'),
        ];
    }
}
