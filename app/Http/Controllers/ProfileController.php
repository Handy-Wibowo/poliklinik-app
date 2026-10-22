<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Halaman Profil dan ganti password, tersedia untuk admin, dokter, dan pasien.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Cast 'hashed' pada model User akan meng-hash nilai ini sekali.
        $user->password = Hash::make($request->validated('password'));
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password berhasil diubah.');
    }
}
