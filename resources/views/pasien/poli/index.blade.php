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
                        <select name="id_poli" required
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
                        <select name="id_jadwal" required
                            class="w-full px-4 py-2 border-2 rounded-lg p-2 bg-white
                                      focus:border-primary focus:outline-none
                                      @error('id_jadwal') border-red-500 @enderror">
                            <option value="" disabled {{ old('id_jadwal') ? '' : 'selected' }}>-- Pilih Jadwal --</option>
                            @foreach($jadwals as $jadwal)
                            <option value="{{ $jadwal->id }}" {{ old('id_jadwal') == $jadwal->id ? 'selected' : '' }}>
                                {{ $jadwal->dokter->nama }} — {{ $jadwal->hari }}, {{ $jadwal->jam_mulai }} - {{ $jadwal->jam_selesai }} ({{ $jadwal->dokter->poli->nama_poli ?? '-' }})
                            </option>
                            @endforeach
                        </select>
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

</x-layouts.app>
