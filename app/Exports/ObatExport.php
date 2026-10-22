<?php

namespace App\Exports;

use App\Models\Obat;
use Illuminate\Support\Collection;

/**
 * Export Data Obat untuk admin. Soal mewajibkan kolom stok dan harga ikut
 * terkirim.
 */
class ObatExport extends SpreadsheetExport
{
    public function title(): string
    {
        return 'Data Obat';
    }

    public function headings(): array
    {
        return ['No', 'Nama Obat', 'Kemasan', 'Harga (Rp)', 'Stok'];
    }

    public function rows(): array
    {
        return $this->obats()
            ->values()
            ->map(fn (Obat $obat, int $index) => [
                $index + 1,
                $obat->nama_obat,
                $obat->kemasan ?? '-',
                (int) $obat->harga,
                (int) $obat->stok,
            ])
            ->all();
    }

    private function obats(): Collection
    {
        return Obat::orderBy('nama_obat')->get();
    }
}
