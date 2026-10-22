<?php

namespace App\Notifications;

use App\Models\Periksa;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi untuk pasien ketika admin memverifikasi pembayarannya (lunas).
 *
 * Memakai channel database dan TIDAK di-queue, sehingga satu kejadian
 * menghasilkan tepat satu baris notifikasi tanpa perlu queue worker.
 */
class PembayaranLunas extends Notification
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
        $poli = $this->periksa->daftarPoli?->jadwalPeriksa?->dokter?->poli?->nama_poli;

        return [
            'tipe' => 'pembayaran_lunas',
            'judul' => 'Pembayaran Terverifikasi',
            'pesan' => 'Pembayaran Anda'
                .($poli ? ' untuk '.$poli : '')
                .' sebesar Rp '.number_format((int) $this->periksa->biaya_periksa, 0, ',', '.')
                .' sudah lunas.',
            'id_periksa' => $this->periksa->id,
            'url' => route('pembayaran.index'),
        ];
    }
}
