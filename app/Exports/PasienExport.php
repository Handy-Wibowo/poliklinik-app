<?php

namespace App\Exports;
use App\Models\User;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;

class PasienExport implements FromCollection
{
    public function collection(): Enumerable
    {
        return User::query()
            ->with('poli')
            ->where('role', 'pasien')
            ->orderBy('nama')
            ->get()
            ->map(fn (User $pasien) => [
                $pasien->nama,
                $pasien->email,
                $pasien->no_rm ?? '-',
                $pasien->no_ktp ?? '-',
                $pasien->no_hp ?? '-',
                $pasien->alamat ?? '-',
            ])
            ->prepend(['Nama', 'Email', 'No RM', 'No KTP', 'No HP', 'Alamat']);
    }
}
