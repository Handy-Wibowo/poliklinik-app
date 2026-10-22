<x-layouts.app title="Dashboard Pasien">

    {{-- ================= BANNER ANTRIAN AKTIF ================= --}}
    @if ($antrianAktif)
        @php
            $jadwalAktif = $antrianAktif->jadwalPeriksa;
            $dokterAktif = $jadwalAktif?->dokter;
            $poliAktif = $dokterAktif?->poli;
            $nomorSaya = $antrianAktif->no_antrian;
            $nomorSekarang = $nomorDilayani[$jadwalAktif?->id] ?? null;
        @endphp

        <div class="rounded-2xl bg-gradient-to-r from-[#1e2d6b] via-[#2d4499] to-[#1a2d7a] text-white p-6 mb-6 shadow-lg">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div>
                    <p class="text-xs uppercase tracking-widest text-white/60 mb-1">Antrian Aktif Anda</p>
                    <h2 class="text-2xl font-bold">
                        {{ $poliAktif->nama_poli ?? 'Poli' }}
                    </h2>
                    <p class="text-sm text-white/80 mt-1">
                        {{ $dokterAktif->nama ?? 'Dokter' }}
                    </p>
                    <p class="text-sm text-white/70 mt-3">
                        <i class="fas fa-calendar-day mr-2"></i>
                        {{ $jadwalAktif->hari ?? '-' }},
                        {{ $jadwalAktif ? substr((string) $jadwalAktif->jam_mulai, 0, 5) : '-' }}
                        &ndash;
                        {{ $jadwalAktif ? substr((string) $jadwalAktif->jam_selesai, 0, 5) : '-' }}
                    </p>
                    <p class="text-sm text-white/70 mt-1">
                        <i class="fas fa-circle-info mr-2"></i>
                        Status: {{ $antrianAktif->status === \App\Models\DaftarPoli::STATUS_DIPERIKSA ? 'Sedang diperiksa' : 'Menunggu dipanggil' }}
                    </p>
                    @if ($antrianAktif->status === \App\Models\DaftarPoli::STATUS_MENUNGGU)
                        <p class="text-sm text-white/70 mt-1">
                            <i class="fas fa-users mr-2"></i>
                            @if (($sisaAntrian ?? 0) === 0)
                                Anda berikutnya dipanggil.
                            @else
                                Masih ada {{ $sisaAntrian }} nomor sebelum Anda.
                            @endif
                        </p>
                    @endif
                </div>

                <div class="flex gap-4">
                    <div class="text-center bg-white/10 rounded-xl px-5 py-4 min-w-[110px]">
                        <p class="text-xs text-white/60 mb-1">Nomor Antrian Anda</p>
                        <p class="text-3xl font-bold">{{ $nomorSaya }}</p>
                        <p class="text-[10px] text-white/50 mt-1">nomor</p>
                    </div>
                    <div class="text-center bg-white/10 rounded-xl px-5 py-4 min-w-[110px]">
                        <p class="text-xs text-white/60 mb-1">Nomor Dipanggil</p>
                        <p class="text-3xl font-bold" data-jadwal-id="{{ $jadwalAktif?->id }}">
                            {{ $nomorSekarang ?? '-' }}
                        </p>
                        <p class="text-[10px] text-white/50 mt-1">nomor</p>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white p-6 mb-6 text-center">
            <i class="fas fa-hourglass-half text-3xl text-slate-300 mb-3"></i>
            <p class="text-slate-600 font-medium">Anda belum terdaftar pada antrian mana pun.</p>
            <p class="text-sm text-slate-400 mt-1">
                Silakan daftar ke poli terlebih dahulu untuk mendapatkan nomor antrian.
            </p>
            <a href="{{ route('pasien.daftar') }}"
               class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-sm font-medium transition">
                <i class="fas fa-clipboard-list"></i>
                Daftar Poli
            </a>
        </div>
    @endif

    {{-- ================= TABEL JADWAL & NOMOR DILAYANI ================= --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h3 class="font-semibold text-slate-800">Jadwal Poliklinik</h3>
            <p class="text-sm text-slate-500 mt-0.5">
                Nomor antrian yang sedang dipanggil diperbarui otomatis.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold">No</th>
                        <th class="px-6 py-3 text-left font-semibold">Poli</th>
                        <th class="px-6 py-3 text-left font-semibold">Dokter</th>
                        <th class="px-6 py-3 text-left font-semibold">Hari</th>
                        <th class="px-6 py-3 text-left font-semibold">Jam Periksa</th>
                        <th class="px-6 py-3 text-left font-semibold">Nomor Dipanggil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jadwals as $i => $jadwal)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-6 py-4 font-medium text-slate-800">
                                {{ $jadwal->dokter->poli->nama_poli ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $jadwal->dokter->nama ?? '-' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $jadwal->hari }}</td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ substr((string) $jadwal->jam_mulai, 0, 5) }}
                                &ndash;
                                {{ substr((string) $jadwal->jam_selesai, 0, 5) }}
                            </td>
                            <td class="px-6 py-4" data-jadwal-id="{{ $jadwal->id }}">
                                @if (isset($nomorDilayani[$jadwal->id]))
                                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-semibold">
                                        {{ $nomorDilayani[$jadwal->id] }}
                                    </span>
                                @else
                                    <span class="text-slate-400">&ndash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                Belum ada jadwal poliklinik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-layouts.app>
