<?php

namespace App\Exports;

use App\Models\JadwalPeriksa;
use Illuminate\Support\Collection;

/**
 * Export Jadwal Periksa untuk dokter yang sedang login.
 *
 * Sesuai soal, data dibatasi pada jadwal milik dokter itu sendiri.
 */
class JadwalPeriksaExport extends SpreadsheetExport
{
    public function __construct(private readonly int $idDokter)
    {
    }

    public function title(): string
    {
        return 'Jadwal Periksa';
    }

    public function headings(): array
    {
        return ['No', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Status'];
    }

    public function rows(): array
    {
        return $this->jadwals()
            ->values()
            ->map(fn (JadwalPeriksa $jadwal, int $index) => [
                $index + 1,
                $jadwal->hari,
                substr((string) $jadwal->jam_mulai, 0, 5),
                substr((string) $jadwal->jam_selesai, 0, 5),
                $jadwal->sedangBerlangsung() ? 'Sedang Berlangsung' : 'Tutup',
            ])
            ->all();
    }

    private function jadwals(): Collection
    {
        return JadwalPeriksa::where('id_dokter', $this->idDokter)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();
    }
}
