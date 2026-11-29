<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DokterController extends Controller
{
    public function index()
    {
        $dokters = User::where('role', 'dokter')->with('poli')->get();
        return view('admin.dokter.index', compact('dokters'));
    }

    public function create()
    {
        $polis = Poli::all();
        return view('admin.dokter.create', compact('polis'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string',
            'no_ktp' => 'required|string|max:16|unique:users,no_ktp',
            'no_hp' => 'required|string|max:15',
            'id_poli' => 'required|string|exists:poli,id',
            'email' => 'required|string|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'no_ktp' => $request->no_ktp,
            'no_hp' => $request->no_hp,
            'id_poli' => $request->id_poli,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'dokter',
        ]);

        return redirect()->route('dokter.index')
            ->with('success', 'Data Dokter Berhasil di tambahkan');
    }

    public function edit(User $dokter)
    {
        $polis = Poli::all();
        return view('admin.dokter.edit', compact('dokter', 'polis'));
    }

    public function update(Request $request, User $dokter)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string',
            'no_ktp' => 'required|string|max:16|unique:users,no_ktp,' . $dokter->id,
            'no_hp' => 'required|string|max:15',
            'id_poli' => 'required|string|exists:poli,id',
            'email' => 'required|string|unique:users,email,' . $dokter->id,
            'password' => 'nullable|string|min:6',
        ]);

        $updateData = [
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'no_ktp' => $request->no_ktp,
            'no_hp' => $request->no_hp,
            'id_poli' => $request->id_poli,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $dokter->password = Hash::make($request->password);
        }

        $dokter->update($updateData);

        return redirect()->route('dokter.index')
            ->with('success', 'Data Dokter Berhasil di ubah');
    }

    public function destroy(User $dokter)
    {
        // Semua foreign key memakai ON DELETE CASCADE, jadi menghapus akun
        // dokter akan ikut menghapus jadwal, pendaftaran, dan hasil periksa.
        if ($dokter->jadwalPeriksas()->exists() || $dokter->periksas()->exists()) {
            return redirect()->route('dokter.index')
                ->with('error', 'Dokter tidak dapat dihapus karena masih memiliki jadwal atau data pemeriksaan');
        }

        $dokter->delete();

        return redirect()->route('dokter.index')
            ->with('success', 'Data Dokter Berhasil dihapus');
    }
}
