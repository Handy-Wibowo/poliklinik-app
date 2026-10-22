<x-layouts.app title="Notifikasi">

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Notifikasi</h2>
            <p class="text-sm text-slate-500 mt-1">
                Pemberitahuan terbaru untuk akun Anda.
            </p>
        </div>

        @if ($notifikasis->total() > 0)
            <form method="POST" action="{{ route('notifikasi.read-all') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium transition">
                    <i class="fas fa-check-double"></i>
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    @if ($notifikasis->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-12 text-center">
            <i class="fas fa-bell-slash text-4xl text-slate-300 mb-4"></i>
            <p class="text-slate-500">Belum ada notifikasi.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($notifikasis as $notifikasi)
                @php
                    $sudahDibaca = $notifikasi->read_at !== null;
                    $judul = $notifikasi->data['judul'] ?? 'Notifikasi';
                    $pesan = $notifikasi->data['pesan'] ?? '';
                @endphp

                <div class="bg-white rounded-xl border p-4 flex items-start gap-4
                            {{ $sudahDibaca ? 'border-slate-200' : 'border-[#2d4499] border-l-4 bg-blue-50/40' }}">

                    <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0
                                {{ $sudahDibaca ? 'bg-slate-100 text-slate-400' : 'bg-[#2d4499] text-white' }}">
                        <i class="fas fa-bell text-sm"></i>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold {{ $sudahDibaca ? 'text-slate-600' : 'text-slate-900' }}">
                                {{ $judul }}
                            </h3>
                            @unless ($sudahDibaca)
                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-600 text-[11px] font-semibold">
                                    Baru
                                </span>
                            @endunless
                        </div>

                        <p class="text-sm mt-1 {{ $sudahDibaca ? 'text-slate-500' : 'text-slate-700' }}">
                            {{ $pesan }}
                        </p>

                        <p class="text-xs text-slate-400 mt-2">
                            {{ $notifikasi->created_at?->translatedFormat('d F Y, H:i') }}
                        </p>
                    </div>

                    @unless ($sudahDibaca)
                        <form method="POST" action="{{ route('notifikasi.read', $notifikasi->id) }}" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-[#2d4499] hover:bg-[#1e2d6b] text-white text-xs font-medium transition">
                                Tandai Dibaca
                            </button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $notifikasis->links() }}
        </div>
    @endif

</x-layouts.app>
