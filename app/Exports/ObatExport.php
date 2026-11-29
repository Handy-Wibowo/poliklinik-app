<?php

namespace App\Exports;
use App\Models\Obat;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;

class ObatExport implements FromCollection
{
    public function collection(): Enumerable
    {
        return Obat::query()
            ->orderBy('nama_obat')
            ->get()
            ->map(fn (Obat $obat) => [
                $obat->nama_obat,
                $obat->kemasan ?? '-',
                (int) $obat->harga,
                (int) ($obat->stok ?? 0),
            ])
            ->prepend(['Nama Obat', 'Kemasan', 'Harga', 'Stok']);
    }
}
