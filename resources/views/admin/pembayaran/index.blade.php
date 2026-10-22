<x-layouts.app title="Verifikasi Pembayaran">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Verifikasi Pembayaran</h2>
            <p class="text-sm text-slate-500 mt-1">
                {{ $jumlahMenunggu }} tagihan menunggu verifikasi.
            </p>
        </div>
    </div>

    {{-- Filter status --}}
    <div class="flex flex-wrap gap-2 mb-5">
        @foreach(['menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'belum' => 'Belum Bayar', 'semua' => 'Semua'] as $nilai => $teks)
        <a href="{{ route('admin.pembayaran.index', ['status' => $nilai]) }}"
            class="px-4 py-2 rounded-lg text-sm font-semibold transition
                      {{ $status === $nilai
                            ? 'bg-[#2d4499] text-white'
                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            {{ $teks }}
        </a>
        @endforeach
    </div>

    {{-- Tabel --}}
    <div class="card bg-base-100 shadow-md border border-slate-200">
        <div class="card-body p-0">
            <div class="overflow-x-auto">
                <table class="table w-full">

                    <thead class="bg-slate-50 text-slate-500 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Pasien</th>
                            <th class="px-6 py-4">Poli / Dokter</th>
                            <th class="px-6 py-4">Biaya</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="text-sm text-slate-700">
                        @forelse($tagihans as $tagihan)

                        @php
                        $statusBayar = $tagihan->status_pembayaran;
                        $badge = match ($statusBayar) {
                        'lunas' => 'bg-emerald-100 text-emerald-700',
                        'menunggu' => 'bg-amber-100 text-amber-700',
                        default => 'bg-slate-100 text-slate-600',
                        };
                        @endphp

                        <tr class="border-t border-slate-100 hover:bg-slate-50 transition">

                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ optional($tagihan->tgl_periksa)->format('d-m-Y H:i') ?? '-' }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $tagihan->daftarPoli->pasien->nama ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $tagihan->daftarPoli->pasien->no_rm ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div>{{ $tagihan->daftarPoli->jadwalPeriksa->dokter->poli->nama_poli ?? '-' }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $tagihan->daftarPoli->jadwalPeriksa->dokter->nama ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 font-semibold whitespace-nowrap">
                                Rp {{ number_format($tagihan->biaya_periksa, 0, ',', '.') }}
                            </td>

                            <td class="px-6 py-4">
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full {{ $badge }}">
                                    {{ ucfirst($statusBayar) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">

                                    @if($tagihan->bukti_pembayaran)
                                    <a href="{{ route('admin.pembayaran.bukti', $tagihan->id) }}" target="_blank"
                                        class="inline-flex items-center gap-1 px-4 py-2 bg-slate-100 hover:bg-slate-200
                                              text-slate-700 text-xs font-semibold rounded-lg transition">
                                        <i class="fas fa-image text-xs"></i>
                                        Lihat Bukti
                                    </a>
                                    @endif

                                    @if($statusBayar !== 'lunas')
                                    <form action="{{ route('admin.pembayaran.verifikasi', $tagihan->id) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            @if(! $tagihan->bukti_pembayaran) disabled @endif
                                            onclick="return confirm('Tandai tagihan ini sebagai lunas?')"
                                            class="inline-flex items-center gap-1 px-4 py-2 bg-emerald-600 hover:bg-emerald-700
                                                   disabled:bg-slate-300 disabled:cursor-not-allowed
                                                   text-white text-xs font-semibold rounded-lg transition">
                                            <i class="fas fa-check text-xs"></i>
                                            Verifikasi
                                        </button>
                                    </form>
                                    @endif

                                </div>
                            </td>

                        </tr>

                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <i class="fas fa-inbox text-3xl mb-3 block"></i>
                                Tidak ada tagihan pada filter ini
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>
    </div>

</x-layouts.app>
