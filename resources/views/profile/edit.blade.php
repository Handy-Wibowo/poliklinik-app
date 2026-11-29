<x-layouts.app title="Profil & Ganti Password">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="javascript:history.back()" class="flex items-center justify-center w-9 h-9
                  rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 transition">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <h2 class="text-xl font-bold text-slate-800">
            Profil & Ganti Password
        </h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Info Akun --}}
        <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
            <div class="card-body p-7">
                <h3 class="text-base font-bold text-slate-800 mb-5">Info Akun</h3>

                <div class="flex flex-col gap-3 text-sm">
                    <div class="flex gap-2">
                        <span class="w-32 text-slate-500 font-medium">Nama</span>
                        <span class="text-slate-800 font-semibold">{{ $user->nama }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-32 text-slate-500 font-medium">Email</span>
                        <span class="text-slate-800">{{ $user->email }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-32 text-slate-500 font-medium">Role</span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                            {{ ucfirst($user->role ?? '-') }}
                        </span>
                    </div>
                    @if($user->role === 'pasien')
                    <div class="flex gap-2">
                        <span class="w-32 text-slate-500 font-medium">No. Rekam Medis</span>
                        <span class="text-slate-800">{{ $user->no_rm ?? '-' }}</span>
                    </div>
                    @endif
                    @if($user->role === 'dokter')
                    <div class="flex gap-2">
                        <span class="w-32 text-slate-500 font-medium">Poli</span>
                        <span class="text-slate-800">{{ optional($user->poli)->nama_poli ?? '-' }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Ganti Password --}}
        <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
            <div class="card-body p-7">

                <h3 class="text-base font-bold text-slate-800 mb-5">Ganti Password</h3>

                <form action="{{ route('profile.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Password Lama --}}
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Password Lama <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="current_password"
                            placeholder="Masukkan password lama..."
                            autocomplete="current-password"
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('current_password') border-red-500 @enderror">
                        @error('current_password')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Baru --}}
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Password Baru <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password"
                            placeholder="Minimal 8 karakter..."
                            autocomplete="new-password"
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('password') border-red-500 @enderror">
                        @error('password')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Konfirmasi --}}
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Konfirmasi Password Baru <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password_confirmation"
                            placeholder="Ulangi password baru..."
                            autocomplete="new-password"
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('password_confirmation') border-red-500 @enderror">
                        @error('password_confirmation')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="flex items-center gap-2 px-6 py-2.5 bg-[#2d4499] hover:bg-[#1e2d6b]
                               text-white rounded-lg text-sm font-semibold transition">
                        <i class="fas fa-key text-xs"></i>
                        Ganti Password
                    </button>
                </form>
            </div>
        </div>

    </div>

</x-layouts.app>
