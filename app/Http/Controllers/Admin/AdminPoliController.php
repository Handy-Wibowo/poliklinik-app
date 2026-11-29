<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Poli;

class AdminPoliController extends Controller
{
    public function index()
    {
        $polis = Poli::all();
        return view('admin.polis.index', compact('polis'));
    }

    public function create()
    {
        return view('admin.polis.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_poli' => 'required',
            'keterangan' => 'nullable',
        ]);

        Poli::create($validated);
        return redirect()->route('polis.index')->with('success', 'Poli berhasil di tambahkan');
    }

    public function edit(string $id)
    {
        $poli = Poli::findOrFail($id);
        return view('admin.polis.edit', compact('poli'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_poli' => 'required',
            'keterangan' => 'nullable',
        ]);

        $poli = Poli::findOrFail($id);
        $poli->update($validated);
        return redirect()->route('polis.index')->with('success', 'Polis berhasil di update');
    }

    public function destroy(string $id)
    {
        $poli = Poli::findOrFail($id);

        // users.id_poli memakai ON DELETE CASCADE, jadi menghapus poli akan
        // ikut menghapus akun dokter yang terhubung. Cegah kehilangan data.
        if ($poli->dokters()->exists()) {
            return redirect()->route('polis.index')
                ->with('error', 'Poli tidak dapat dihapus karena masih dipakai oleh dokter');
        }

        $poli->delete();

        return redirect()->route('polis.index')->with('success', 'Poli berhasil di hapus');
    }
}
