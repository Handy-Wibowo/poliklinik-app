<x-layouts.app title="Pendaftaran Poli">

    {{-- Flash message --}}
    @if(session('success'))
    <div class="alert alert-success shadow-lg mb-6">
        <i class="fas fa-check-circle"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-error shadow-lg mb-6">
        <i class="fas fa-exclamation-circle"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('pasien.dashboard') }}" class="flex items-center justify-center w-9 h-9
                  rounded-lg bg-slate-100 hover:bg-slate-200
                  text-slate-600 transition">
            <i class="fas fa-arrow-left text-sm"></i>
        </a>

        <h2 class="text-2xl font-bold text-slate-800">
            Pendaftaran Poli
        </h2>
    </div>

    {{-- Card --}}
    @if ($antrianAktif)
        @php
            $jadwalAktif = $antrianAktif->jadwalPeriksa;
            $dokterAktif = $jadwalAktif?->dokter;
            $poliAktif = $dokterAktif?->poli;
        @endphp

        {{-- Sudah punya pendaftaran aktif: form ditutup, tampilkan ringkasan. --}}
        <div class="card bg-base-100 shadow-md rounded-2xl border border-amber-300">
            <div class="card-body p-8">

                <div class="flex items-start gap-4">
                    <div class="flex items-center justify-center w-11 h-11 rounded-xl bg-amber-100 text-amber-600 shrink-0">
                        <i class="fas fa-hourglass-half"></i>
                    </div>

                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-slate-800">
                            Anda masih punya pendaftaran yang berjalan
                        </h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Satu pasien hanya boleh memiliki satu pendaftaran aktif. Selesaikan
                            pemeriksaan ini dulu sebelum mendaftar ke poli lain.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Poli &amp; Dokter</p>
                        <p class="font-semibold text-slate-800">{{ $poliAktif->nama_poli ?? '-' }}</p>
                        <p class="text-sm text-slate-600">{{ $dokterAktif->nama ?? '-' }}</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Jadwal</p>
                        <p class="font-semibold text-slate-800">{{ $jadwalAktif->hari ?? '-' }}</p>
                        <p class="text-sm text-slate-600">
                            {{ $jadwalAktif ? substr((string) $jadwalAktif->jam_mulai, 0, 5) : '-' }}
                            &ndash;
                            {{ $jadwalAktif ? substr((string) $jadwalAktif->jam_selesai, 0, 5) : '-' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Nomor Antrian Anda</p>
                        <p class="text-2xl font-bold text-[#2d4499]">{{ $antrianAktif->no_antrian }}</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Status</p>
                        <p class="font-semibold text-slate-800">
                            {{ $antrianAktif->status === \App\Models\DaftarPoli::STATUS_DIPERIKSA ? 'Sedang diperiksa' : 'Menunggu dipanggil' }}
                        </p>
                        @if ($antrianAktif->keluhan)
                            <p class="text-sm text-slate-600 mt-1">Keluhan: {{ $antrianAktif->keluhan }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-3 mt-6">
                    <a href="{{ route('pasien.dashboard') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#2d4499] hover:bg-[#1e2d6b]
                               text-white text-sm font-semibold rounded-xl transition">
                        <i class="fas fa-gauge-high text-xs"></i>
                        Lihat Dashboard
                    </a>
                    <a href="{{ route('riwayat-pendaftaran.index') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-100 hover:bg-slate-200
                               text-slate-700 text-sm font-semibold rounded-xl transition">
                        <i class="fas fa-clock-rotate-left text-xs"></i>
                        Riwayat Pendaftaran
                    </a>
                </div>

            </div>
        </div>
    @else
    <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
        <div class="card-body p-8">

            <form action="{{ route('pasien.daftar.submit') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                    {{-- Nomor Rekam Medis (readonly) --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Nomor Rekam Medis
                        </label>
                        <input type="text" value="{{ auth()->user()->no_rm }}" readonly
                            class="w-full px-4 py-2 border-2 rounded-lg p-2
                                      bg-slate-50 text-slate-500 cursor-not-allowed
                                      focus:outline-none">
                    </div>

                    {{-- Pilih Poli --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Pilih Poli <span class="text-red-500">*</span>
                        </label>
                        <select name="id_poli" id="pilihPoli" required
                            class="w-full px-4 py-2 border-2 rounded-lg p-2 bg-white
                                      focus:border-primary focus:outline-none
                                      @error('id_poli') border-red-500 @enderror">
                            <option value="" disabled {{ old('id_poli') ? '' : 'selected' }}>-- Pilih Poli --</option>
                            @foreach($polis as $poli)
                            <option value="{{ $poli->id }}" {{ old('id_poli') == $poli->id ? 'selected' : '' }}>
                                {{ $poli->nama_poli }}
                            </option>
                            @endforeach
                        </select>
                        @error('id_poli')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Pilih Jadwal Periksa --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Pilih Jadwal Periksa <span class="text-red-500">*</span>
                        </label>
                        <select name="id_jadwal" id="pilihJadwal" required disabled
                            class="w-full px-4 py-2 border-2 rounded-lg p-2 bg-white
                                      disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed
                                      focus:border-primary focus:outline-none
                                      @error('id_jadwal') border-red-500 @enderror">
                            <option value="" disabled {{ old('id_jadwal') ? '' : 'selected' }}>-- Pilih Poli dahulu --</option>
                            @foreach($jadwals as $jadwal)
                            <option value="{{ $jadwal->id }}"
                                data-poli="{{ $jadwal->dokter->id_poli }}"
                                {{ old('id_jadwal') == $jadwal->id ? 'selected' : '' }}>
                                {{ $jadwal->dokter->nama }} — {{ $jadwal->hari }}, {{ $jadwal->jam_mulai }} - {{ $jadwal->jam_selesai }}
                            </option>
                            @endforeach
                        </select>
                        <p id="infoJadwal" class="text-xs text-slate-500 mt-1">
                            Pilih poli terlebih dahulu untuk melihat jadwal dokter yang bertugas.
                        </p>
                        @error('id_jadwal')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Keluhan --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Keluhan
                        </label>
                        <textarea name="keluhan" rows="4"
                            placeholder="Tulis keluhan anda..."
                            class="w-full px-4 py-2 border-2 rounded-lg p-2
                                      focus:border-primary focus:outline-none
                                      @error('keluhan') border-red-500 @enderror">{{ old('keluhan') }}</textarea>
                        @error('keluhan')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Submit --}}
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5
                              bg-[#2d4499] hover:bg-[#1e2d6b]
                              text-white text-sm font-semibold
                              rounded-xl transition">
                        <i class="fas fa-clipboard-check text-xs"></i>
                        Daftar Poli
                    </button>
                </div>

            </form>

        </div>
    </div>
    @endif

    @push('scripts')
    <script>
        // Jadwal hanya boleh berisi dokter yang bertugas di poli terpilih.
        // Server tetap memvalidasi pasangan poli/jadwal; ini hanya lapisan UI.
        (function () {
            const pilihPoli = document.getElementById('pilihPoli');
            const pilihJadwal = document.getElementById('pilihJadwal');
            const infoJadwal = document.getElementById('infoJadwal');

            if (!pilihPoli || !pilihJadwal) {
                return;
            }

            // Simpan semua opsi jadwal sekali, supaya bisa disaring berulang.
            const semuaOpsi = Array.from(pilihJadwal.querySelectorAll('option[data-poli]'));

            function saring(poliId) {
                let jumlah = 0;

                semuaOpsi.forEach(function (opsi) {
                    const cocok = poliId !== '' && opsi.dataset.poli === poliId;

                    opsi.hidden = !cocok;
                    opsi.disabled = !cocok;

                    if (cocok) {
                        jumlah++;
                    }
                });

                if (poliId === '') {
                    pilihJadwal.disabled = true;
                    pilihJadwal.value = '';
                    infoJadwal.textContent = 'Pilih poli terlebih dahulu untuk melihat jadwal dokter yang bertugas.';
                    return;
                }

                pilihJadwal.disabled = false;

                // Buang pilihan lama yang kini tersembunyi.
                if (pilihJadwal.selectedOptions.length > 0 && pilihJadwal.selectedOptions[0].hidden) {
                    pilihJadwal.value = '';
                }

                infoJadwal.textContent = jumlah > 0
                    ? jumlah + ' jadwal tersedia untuk poli ini.'
                    : 'Belum ada jadwal untuk poli ini.';
            }

            pilihPoli.addEventListener('change', function () {
                pilihJadwal.value = '';
                saring(this.value);
            });

            // Jalankan sekali saat halaman dimuat (mis. setelah validasi gagal).
            saring(pilihPoli.value);
        })();
    </script>
    @endpush

</x-layouts.app>
