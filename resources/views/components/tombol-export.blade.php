{{-- Tombol Export Excel. Dipakai di halaman index admin & dokter. --}}
@props(['route'])

<a href="{{ $route }}"
    class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700
              text-white rounded-xl text-sm font-semibold transition">
    <i class="fas fa-file-excel text-sm"></i>
    Export Excel
</a>
