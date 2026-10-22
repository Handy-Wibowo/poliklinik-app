<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Export Data Dokter untuk admin.
 */
class DokterExport extends SpreadsheetExport
{
    public function title(): string
    {
        return 'Data Dokter';
    }

    public function headings(): array
    {
        return ['No', 'Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'Poli'];
    }

    public function rows(): array
    {
        return $this->dokters()
            ->values()
            ->map(fn (User $dokter, int $index) => [
                $index + 1,
                $dokter->nama,
                $dokter->email,
                $dokter->no_ktp,
                $dokter->no_hp,
                $dokter->alamat,
                $dokter->poli?->nama_poli ?? '-',
            ])
            ->all();
    }

    private function dokters(): Collection
    {
        return User::where('role', 'dokter')
            ->with('poli')
            ->orderBy('nama')
            ->get();
    }
}
