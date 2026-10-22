<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Export Data Pasien untuk admin.
 */
class PasienExport extends SpreadsheetExport
{
    public function title(): string
    {
        return 'Data Pasien';
    }

    public function headings(): array
    {
        return ['No', 'No. Rekam Medis', 'Nama Pasien', 'Email', 'No. KTP', 'No. HP', 'Alamat'];
    }

    public function rows(): array
    {
        return $this->pasiens()
            ->values()
            ->map(fn (User $pasien, int $index) => [
                $index + 1,
                $pasien->no_rm,
                $pasien->nama,
                $pasien->email,
                $pasien->no_ktp,
                $pasien->no_hp,
                $pasien->alamat,
            ])
            ->all();
    }

    private function pasiens(): Collection
    {
        return User::where('role', 'pasien')
            ->orderBy('nama')
            ->get();
    }
}
