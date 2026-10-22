<x-layouts.app title="Riwayat Pendaftaran">

    <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-800">Riwayat Pendaftaran</h2>
        <p class="text-sm text-slate-500 mt-1">
            Seluruh pendaftaran poli Anda, terbaru lebih dulu.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold">No</th>
                        <th class="px-6 py-3 text-left font-semibold">Poli</th>
                        <th class="px-6 py-3 text-left font-semibold">Dokter</th>
                        <th class="px-6 py-3 text-left font-semibold">Tanggal Jadwal</th>
                        <th class="px-6 py-3 text-left font-semibold">No. Antrian</th>
                        <th class="px-6 py-3 text-left font-semibold">Status</th>
                        <th class="px-6 py-3 text-left font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayats as $i => $riwayat)
                        @php
                            $jadwal = $riwayat->jadwalPeriksa;
                            $periksa = $riwayat->periksas->first();
                            $sudahDiperiksa = $periksa !== null;
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 text-slate-500">
                                {{ $riwayats->firstItem() + $i }}
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-800">
                                {{ $jadwal->dokter->poli->nama_poli ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ $jadwal->dokter->nama ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ $jadwal->hari ?? '-' }},
                                {{ $jadwal ? substr((string) $jadwal->jam_mulai, 0, 5) : '-' }}
                                &ndash;
                                {{ $jadwal ? substr((string) $jadwal->jam_selesai, 0, 5) : '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">
                                    {{ $riwayat->no_antrian }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @switch($riwayat->status)
                                    @case(\App\Models\DaftarPoli::STATUS_SELESAI)
                                        <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-medium">
                                            Selesai
                                        </span>
                                        @break
                                    @case(\App\Models\DaftarPoli::STATUS_DIPERIKSA)
                                        <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700 font-medium">
                                            Sedang Diperiksa
                                        </span>
                                        @break
                                    @default
                                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-700 font-medium">
                                            Menunggu
                                        </span>
                                @endswitch
                            </td>
                            <td class="px-6 py-4">
                                @if ($sudahDiperiksa)
                                    <a href="{{ route('riwayat-pendaftaran.show', $riwayat->id) }}"
                                       class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-xs font-medium transition">
                                        <i class="fas fa-eye"></i>
                                        Detail
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">Belum diperiksa</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                Belum ada riwayat pendaftaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $riwayats->links() }}
    </div>

</x-layouts.app>
