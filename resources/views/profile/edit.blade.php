<x-layouts.app title="Profil">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-base-content">Profil Saya</h2>
        <p class="text-sm text-base-content/60 mt-1">Ubah password akun Anda.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Ringkasan akun --}}
        <div class="lg:col-span-1">
            <div class="card bg-base-100 shadow-sm">
                <div class="card-body">
                    <h3 class="card-title text-base">Informasi Akun</h3>
                    <div class="mt-2 space-y-3 text-sm">
                        <div>
                            <div class="text-base-content/50 text-xs">Nama</div>
                            <div class="font-semibold">{{ $user->nama }}</div>
                        </div>
                        <div>
                            <div class="text-base-content/50 text-xs">Email</div>
                            <div class="font-semibold break-all">{{ $user->email }}</div>
                        </div>
                        <div>
                            <div class="text-base-content/50 text-xs">Role</div>
                            <div class="font-semibold capitalize">{{ $user->role }}</div>
                        </div>
                        @if($user->no_rm)
                        <div>
                            <div class="text-base-content/50 text-xs">Nomor Rekam Medis</div>
                            <div class="font-semibold">{{ $user->no_rm }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Form ganti password --}}
        <div class="lg:col-span-2">
            <div class="card bg-base-100 shadow-sm">
                <div class="card-body">
                    <h3 class="card-title text-base">Ganti Password</h3>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="form-control">
                            <label class="label" for="current_password">
                                <span class="label-text font-medium">Password Lama</span>
                            </label>
                            <input type="password" id="current_password" name="current_password"
                                class="input input-bordered w-full @error('current_password') input-error @enderror"
                                required autocomplete="current-password">
                            @error('current_password')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                            @enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="password">
                                <span class="label-text font-medium">Password Baru</span>
                            </label>
                            <input type="password" id="password" name="password"
                                class="input input-bordered w-full @error('password') input-error @enderror"
                                required autocomplete="new-password">
                            <label class="label">
                                <span class="label-text-alt text-base-content/50">Minimal 8 karakter dan harus berbeda dari password lama.</span>
                            </label>
                            @error('password')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                            @enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="password_confirmation">
                                <span class="label-text font-medium">Konfirmasi Password Baru</span>
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                class="input input-bordered w-full" required autocomplete="new-password">
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button type="submit" class="btn bg-[#2d4499] hover:bg-[#1e2d6b] text-white">
                                <i class="fas fa-key"></i>
                                Simpan Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>
