<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;

class DokterExport implements FromCollection
{
    public function collection(): Enumerable
    {
        return User::query()
            ->with('poli')
            ->where('role', 'dokter')
            ->orderBy('nama')
            ->get()
            ->map(fn (User $dokter) => [
                $dokter->nama,
                $dokter->email,
                $dokter->no_ktp ?? '-',
                $dokter->no_hp ?? '-',
                $dokter->alamat ?? '-',
                $dokter->poli?->nama_poli ?? '-',
            ])
            ->prepend(['Nama', 'Email', 'No KTP', 'No HP', 'Alamat', 'Poli']);
    }
}
