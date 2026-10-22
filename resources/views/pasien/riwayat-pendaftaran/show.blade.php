<x-layouts.app title="Detail Riwayat Pendaftaran">

    @php
        $jadwal = $riwayat->jadwalPeriksa;
        $dokter = $jadwal?->dokter;
        $poli = $dokter?->poli;
        $periksa = $riwayat->periksas->first();
        $totalObat = $periksa
            ? $periksa->detailPeriksas->sum(fn ($d) => $d->subtotal())
            : 0;
    @endphp

    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('riwayat-pendaftaran.index') }}"
           class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm transition">
            <i class="fas fa-arrow-left"></i>
            Kembali
        </a>
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Detail Pemeriksaan</h2>
            <p class="text-sm text-slate-500 mt-0.5">
                {{ $poli->nama_poli ?? '-' }} &middot; {{ $dokter->nama ?? '-' }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Informasi pendaftaran --}}
        <div class="lg:col-span-1 bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-semibold text-slate-800 mb-4">Informasi Pendaftaran</h3>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Poli</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $poli->nama_poli ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Dokter</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $dokter->nama ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Hari</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $jadwal->hari ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Jam Periksa</dt>
                    <dd class="font-medium text-slate-800 text-right">
                        {{ $jadwal ? substr((string) $jadwal->jam_mulai, 0, 5) : '-' }}
                        &ndash;
                        {{ $jadwal ? substr((string) $jadwal->jam_selesai, 0, 5) : '-' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">No. Antrian</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $riwayat->no_antrian }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Keluhan</dt>
                    <dd class="font-medium text-slate-800 text-right">{{ $riwayat->keluhan ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Tanggal Periksa</dt>
                    <dd class="font-medium text-slate-800 text-right">
                        {{ $periksa?->tgl_periksa?->translatedFormat('d F Y, H:i') ?? '-' }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Catatan dokter + obat + biaya --}}
        <div class="lg:col-span-2 space-y-6">

            <div class="bg-white rounded-xl border border-slate-200 p-6">
                <h3 class="font-semibold text-slate-800 mb-3">Catatan Dokter</h3>
                <p class="text-sm text-slate-600 whitespace-pre-line">
                    {{ $periksa->catatan ?: 'Tidak ada catatan.' }}
                </p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h3 class="font-semibold text-slate-800">Obat yang Diresepkan</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold">No</th>
                                <th class="px-6 py-3 text-left font-semibold">Nama Obat</th>
                                <th class="px-6 py-3 text-left font-semibold">Kemasan</th>
                                <th class="px-6 py-3 text-center font-semibold">Jumlah</th>
                                <th class="px-6 py-3 text-right font-semibold">Harga</th>
                                <th class="px-6 py-3 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($periksa?->detailPeriksas ?? [] as $i => $detail)
                                <tr>
                                    <td class="px-6 py-3 text-slate-500">{{ $i + 1 }}</td>
                                    <td class="px-6 py-3 text-slate-800">{{ $detail->obat->nama_obat ?? '-' }}</td>
                                    <td class="px-6 py-3 text-slate-600">{{ $detail->obat->kemasan ?? '-' }}</td>
                                    <td class="px-6 py-3 text-center text-slate-600">{{ $detail->jumlah }}</td>
                                    <td class="px-6 py-3 text-right text-slate-600">
                                        Rp {{ number_format((int) ($detail->obat->harga ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3 text-right text-slate-700 font-semibold">
                                        Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                                        Tidak ada obat yang diresepkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-500">Total Biaya Periksa</span>
                    <span class="text-xl font-bold text-slate-800">
                        Rp {{ number_format((int) ($periksa->biaya_periksa ?? 0), 0, ',', '.') }}
                    </span>
                </div>
                @if ($periksa)
                    <p class="text-xs text-slate-400 mt-2">
                        Terdiri dari biaya jasa Rp 150.000 dan obat Rp
                        {{ number_format($totalObat, 0, ',', '.') }}.
                    </p>
                @endif
            </div>

        </div>
    </div>

</x-layouts.app>
