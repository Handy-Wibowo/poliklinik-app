<?php

namespace App\Exports;

use App\Models\Periksa;
use Illuminate\Support\Collection;

/**
 * Export Riwayat Pasien untuk dokter yang sedang login.
 *
 * Hanya memuat pemeriksaan yang dilakukan dokter itu sendiri, memakai pola
 * whereHas yang sama dengan RiwayatPasienController supaya scoping konsisten.
 */
class RiwayatPasienExport extends SpreadsheetExport
{
    public function __construct(private readonly int $idDokter)
    {
    }

    public function title(): string
    {
        return 'Riwayat Pasien';
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Periksa',
            'No. Rekam Medis',
            'Nama Pasien',
            'Poli',
            'Keluhan',
            'Catatan Dokter',
            'Total Biaya (Rp)',
        ];
    }

    public function rows(): array
    {
        return $this->periksas()
            ->values()
            ->map(fn (Periksa $periksa, int $index) => [
                $index + 1,
                optional($periksa->tgl_periksa)->format('d-m-Y H:i') ?? '-',
                $periksa->daftarPoli?->pasien?->no_rm ?? '-',
                $periksa->daftarPoli?->pasien?->nama ?? '-',
                $periksa->daftarPoli?->jadwalPeriksa?->dokter?->poli?->nama_poli ?? '-',
                $periksa->daftarPoli?->keluhan ?? '-',
                $periksa->catatan ?? '-',
                (int) $periksa->biaya_periksa,
            ])
            ->all();
    }

    private function periksas(): Collection
    {
        return Periksa::whereHas('daftarPoli.jadwalPeriksa', function ($query) {
            $query->where('id_dokter', $this->idDokter);
        })
            ->with([
                'daftarPoli.pasien',
                'daftarPoli.jadwalPeriksa.dokter.poli',
            ])
            ->orderBy('tgl_periksa', 'desc')
            ->get();
    }
}
