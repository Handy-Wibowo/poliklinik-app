<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Perubahan nomor antrian yang sedang dilayani pada satu jadwal (PDF §C.4).
 *
 * Channel publik `antrian` hanya membawa nomor antrian dan id jadwal/poli —
 * tidak ada identitas pasien, sehingga aman disiarkan tanpa otorisasi.
 *
 * ShouldBroadcastNow dipakai supaya event langsung dikirim tanpa queue worker,
 * sesuai QUEUE_CONNECTION=sync pada proyek ini.
 */
class AntrianDiperbarui implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $idJadwal,
        public readonly ?int $idPoli,
        public readonly ?int $nomor,
    ) {
    }

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        return [new Channel('antrian')];
    }

    public function broadcastAs(): string
    {
        return 'antrian.diperbarui';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'id_jadwal' => $this->idJadwal,
            'id_poli' => $this->idPoli,
            'nomor' => $this->nomor,
        ];
    }
}
