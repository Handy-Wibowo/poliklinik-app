<header class="bg-base-100 border-b border-base-300 h-16 flex items-center px-6 gap-4 sticky top-0 z-30 shadow-sm">

    {{-- Mobile Hamburger --}}
    <button onclick="toggleSidebar()" class="btn btn-square btn-ghost lg:hidden">
        <i data-lucide="menu" class="w-5 h-5"></i>
    </button>

    {{-- Breadcrumb --}}
    <div class="flex-1">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-base-content/50">Poliklinik</span>
            <i data-lucide="chevron-right" class="w-4 h-4 text-base-content/30"></i>
            <span class="font-semibold text-base-content">
                {{ $title ?? 'Dashboard' }}
            </span>
        </div>
    </div>

    {{-- Notifikasi: dropdown supaya pengguna tidak meninggalkan halaman yang sedang dibuka.
         Memakai <details> agar tetap bisa dibuka walau JavaScript mati. --}}
    @auth
        <details id="dropdownNotifikasi" class="relative">
            <summary
                class="btn btn-square btn-ghost relative list-none [&::-webkit-details-marker]:hidden cursor-pointer"
                title="Notifikasi{{ $jumlahBelumDibaca > 0 ? ' ('.$jumlahBelumDibaca.' belum dibaca)' : '' }}"
                aria-label="Notifikasi{{ $jumlahBelumDibaca > 0 ? ', '.$jumlahBelumDibaca.' belum dibaca' : '' }}">
                <i class="fas fa-bell w-5 h-5"></i>
                @if ($jumlahBelumDibaca > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">
                        {{ $jumlahBelumDibaca > 99 ? '99+' : $jumlahBelumDibaca }}
                    </span>
                @endif
            </summary>

            <div class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-slate-200 z-50 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100">
                    <span class="text-sm font-semibold text-slate-700">Notifikasi</span>
                    @if ($jumlahBelumDibaca > 0)
                        <form method="POST" action="{{ route('notifikasi.read-all') }}">
                            @csrf
                            <input type="hidden" name="kembali" value="{{ url()->current() }}">
                            <button type="submit" class="text-xs font-semibold text-[#2d4499] hover:underline">
                                Tandai semua dibaca
                            </button>
                        </form>
                    @endif
                </div>

                <div class="max-h-80 overflow-y-auto">
                    @forelse ($notifikasiTerbaru as $notifikasi)
                        @php
                            $sudahDibaca = $notifikasi->read_at !== null;
                            $judul = $notifikasi->data['judul'] ?? 'Notifikasi';
                            $pesan = $notifikasi->data['pesan'] ?? '';
                        @endphp
                        <div class="px-4 py-3 border-b border-slate-100 last:border-b-0 {{ $sudahDibaca ? '' : 'bg-blue-50/60' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-800 truncate">{{ $judul }}</span>
                                        @unless ($sudahDibaca)
                                            <span class="shrink-0 px-1.5 py-0.5 rounded-full bg-red-500 text-white text-[10px] font-bold">Baru</span>
                                        @endunless
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $pesan }}</p>
                                    <span class="text-[11px] text-slate-400 mt-1 block">
                                        {{ $notifikasi->created_at?->translatedFormat('d M Y, H:i') }}
                                    </span>
                                </div>

                                @unless ($sudahDibaca)
                                    <form method="POST" action="{{ route('notifikasi.read', $notifikasi->id) }}" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="kembali" value="{{ url()->current() }}">
                                        <button type="submit" class="text-[11px] font-semibold text-[#2d4499] hover:underline">
                                            Tandai dibaca
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-sm text-slate-400">
                            <i class="fas fa-bell-slash text-xl mb-2 block"></i>
                            Belum ada notifikasi.
                        </div>
                    @endforelse
                </div>

                <a href="{{ route('notifikasi.index') }}"
                   class="block px-4 py-3 text-center text-xs font-semibold text-[#2d4499] bg-slate-50 hover:bg-slate-100 border-t border-slate-100">
                    Lihat semua notifikasi
                </a>
            </div>
        </details>
    @endauth

    {{-- Fullscreen --}}
    <button onclick="toggleFullscreen()" class="btn btn-square btn-ghost">
        <i id="fsIcon" class="fas fa-expand w-5 h-5"></i>
    </button>

    {{-- User Info --}}
    <div class="flex items-center gap-3">

        @php
            // Kolom nama pada tabel users bernama `nama`, bukan `name`.
            $namaUser = auth()->user()->nama ?? 'Pengguna';
        @endphp

        <div class="text-right hidden sm:block">
            <div class="text-sm font-semibold leading-tight">
                {{ $namaUser }}
            </div>
            <div class="text-xs text-base-content/50 leading-tight">
                {{ auth()->user()->role ?? 'Admin Sistem' }}
            </div>
        </div>

        <div class="avatar">
            <div class="w-10 h-10 rounded-full bg-primary text-primary-content flex items-center justify-center">
                <span class="text-sm font-semibold leading-none">
                    {{ strtoupper(substr($namaUser, 0, 1)) }}
                </span>
            </div>
        </div>
    </div>

</header>

<script>
    function toggleFullscreen() {
    const icon = document.getElementById('fsIcon');

    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen();
        icon.classList.remove('fa-expand');
        icon.classList.add('fa-compress');
    } else {
        document.exitFullscreen();
        icon.classList.remove('fa-compress');
        icon.classList.add('fa-expand');
    }
}

// Tutup dropdown notifikasi saat klik di luar atau tekan Escape.
document.addEventListener('click', function (event) {
    const dropdown = document.getElementById('dropdownNotifikasi');

    if (dropdown && dropdown.open && !dropdown.contains(event.target)) {
        dropdown.open = false;
    }
});

document.addEventListener('keydown', function (event) {
    const dropdown = document.getElementById('dropdownNotifikasi');

    if (event.key === 'Escape' && dropdown && dropdown.open) {
        dropdown.open = false;
        const ringkasan = dropdown.querySelector('summary');
        if (ringkasan) {
            ringkasan.focus();
        }
    }
});
</script>
