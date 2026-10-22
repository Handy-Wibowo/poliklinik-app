<x-layouts.app title="Pembayaran">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Pembayaran</h2>
            <p class="text-sm text-slate-500 mt-1">
                Tagihan dari hasil pemeriksaan Anda. Unggah bukti pembayaran untuk diverifikasi admin.
            </p>
        </div>
    </div>

    {{-- Daftar tagihan --}}
    <div class="space-y-4">

        @forelse($tagihans as $tagihan)

        @php
        $status = $tagihan->status_pembayaran;
        $badge = match ($status) {
        'lunas' => 'bg-emerald-100 text-emerald-700',
        'menunggu' => 'bg-amber-100 text-amber-700',
        default => 'bg-slate-100 text-slate-600',
        };
        $label = match ($status) {
        'lunas' => 'Lunas',
        'menunggu' => 'Menunggu Verifikasi',
        default => 'Belum Bayar',
        };
        @endphp

        <div class="card bg-base-100 shadow-md border border-slate-200">
            <div class="card-body p-6">

                {{-- Info pemeriksaan --}}
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="text-xs uppercase tracking-wider text-slate-400">Tanggal Periksa</div>
                        <div class="font-semibold text-slate-800">
                            {{ optional($tagihan->tgl_periksa)->format('d-m-Y H:i') ?? '-' }}
                        </div>
                        <div class="text-sm text-slate-500 mt-1">
                            {{ $tagihan->daftarPoli->jadwalPeriksa->dokter->poli->nama_poli ?? '-' }}
                            &middot;
                            {{ $tagihan->daftarPoli->jadwalPeriksa->dokter->nama ?? '-' }}
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="text-xs uppercase tracking-wider text-slate-400">Total Biaya</div>
                        <div class="text-xl font-bold text-slate-800">
                            Rp {{ number_format($tagihan->biaya_periksa, 0, ',', '.') }}
                        </div>
                        <span class="inline-block mt-2 px-3 py-1 text-xs font-semibold rounded-full {{ $badge }}">
                            {{ $label }}
                        </span>
                    </div>
                </div>

                {{-- Rincian obat --}}
                @if($tagihan->detailPeriksas->isNotEmpty())
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <div class="text-xs uppercase tracking-wider text-slate-400 mb-2">Obat yang Diresepkan</div>
                    <ul class="text-sm text-slate-600 space-y-1">
                        @foreach($tagihan->detailPeriksas as $detail)
                        <li class="flex justify-between gap-3">
                            <span>
                                {{ $detail->obat->nama_obat ?? '-' }}
                                <span class="text-xs text-slate-400">x {{ $detail->jumlah }}</span>
                            </span>
                            <span>Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                {{-- Aksi --}}
                <div class="mt-4 border-t border-slate-100 pt-4">
                    @if($status === 'lunas')

                    <p class="text-sm text-emerald-700 flex items-center gap-2">
                        <i class="fas fa-circle-check"></i>
                        Pembayaran sudah diverifikasi admin
                        @if($tagihan->diverifikasi_pada)
                        pada {{ $tagihan->diverifikasi_pada->format('d-m-Y H:i') }}
                        @endif
                    </p>

                    @else

                    <div class="flex flex-wrap items-center gap-3">
                        <form action="{{ route('pembayaran.upload', $tagihan->id) }}" method="POST"
                            enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                            @csrf

                            <input type="file" name="bukti" accept="image/jpeg,image/jpg,image/png"
                                class="file-input file-input-bordered file-input-sm w-full max-w-xs @error('bukti') file-input-error @enderror"
                                required>

                            <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-[#2d4499] hover:bg-[#1e2d6b]
                                       text-white text-sm font-semibold rounded-lg transition">
                                <i class="fas fa-upload text-xs"></i>
                                Unggah Bukti
                            </button>
                        </form>

                        @if($tagihan->bukti_pembayaran)
                        <span class="text-xs text-slate-500">
                            Bukti sudah diunggah, silakan tunggu verifikasi admin.
                        </span>
                        @endif
                    </div>

                    @error('bukti')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-slate-400 mt-2">
                        Format JPG/JPEG/PNG, maksimal 2 MB.
                    </p>

                    @endif
                </div>

            </div>
        </div>

        @empty

        <div class="card bg-base-100 shadow-md border border-slate-200">
            <div class="card-body items-center text-center py-16">
                <i class="fas fa-receipt text-4xl text-slate-300 mb-3"></i>
                <p class="text-slate-500">Belum ada tagihan pembayaran.</p>
                <p class="text-sm text-slate-400">Tagihan muncul setelah dokter menyelesaikan pemeriksaan Anda.</p>
            </div>
        </div>

        @endforelse

    </div>

</x-layouts.app>
