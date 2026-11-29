<x-layouts.app title="Riwayat Pendaftaran">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('pasien.dashboard') }}" class="flex items-center justify-center w-9 h-9
                  rounded-lg bg-slate-100 hover:bg-slate-200
                  text-slate-600 transition">
            <i class="fas fa-arrow-left text-sm"></i>
        </a>
        <h2 class="text-2xl font-bold text-slate-800">
            Riwayat Pendaftaran
        </h2>
    </div>

    {{-- Card --}}
    <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
        <div class="card-body p-0">

            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">

                    {{-- Table Head --}}
                    <thead class="bg-slate-100 text-slate-500 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-6 py-4">Nama Poli</th>
                            <th class="px-6 py-4">Nama Dokter</th>
                            <th class="px-6 py-4">Tanggal Jadwal</th>
                            <th class="px-6 py-4">No. Antrian</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    {{-- Table Body --}}
                    <tbody class="text-sm text-slate-700">
                        @forelse($daftarPolis as $daftar)
                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ optional(optional($daftar->jadwalPeriksa?->dokter)->poli)->nama_poli ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ $daftar->jadwalPeriksa?->dokter->nama ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ $daftar->jadwalPeriksa?->hari ?? '-' }},
                                {{ $daftar->jadwalPeriksa?->jam_mulai ?? '-' }} - {{ $daftar->jadwalPeriksa?->jam_selesai ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ $daftar->no_antrian }}
                            </td>

                            <td class="px-6 py-4">
                                @if($daftar->periksas->isNotEmpty())
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full
                                             bg-emerald-100 text-emerald-700 text-xs font-semibold">
                                    <i class="fas fa-circle-check text-[10px]"></i>
                                    Sudah Diperiksa
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full
                                             bg-amber-100 text-amber-700 text-xs font-semibold">
                                    <i class="fas fa-clock text-[10px]"></i>
                                    Belum Diperiksa
                                </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right">
                                @if($daftar->periksas->isNotEmpty())
                                <a href="{{ route('riwayat-pendaftaran.show', $daftar->id) }}"
                                   class="inline-flex items-center gap-1 px-4 py-2
                                          bg-[#2d4499] hover:bg-[#1e2d6b]
                                          text-white text-xs font-semibold
                                          rounded-lg transition">
                                    <i class="fas fa-eye"></i>
                                    Detail
                                </a>
                                @else
                                <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <i class="fas fa-inbox text-3xl mb-3 block"></i>
                                Belum ada riwayat pendaftaran
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</x-layouts.app>
