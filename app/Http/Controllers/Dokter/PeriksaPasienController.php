<?php

namespace App\Http\Controllers\Dokter;

use App\Events\AntrianDiperbarui;
use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    /**
     * Tarif jasa pemeriksaan yang ditambahkan ke subtotal obat.
     */
    private const BIAYA_JASA = 150000;

    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $daftarPoli = $this->daftarPoliMilikDokter($id);

        $obats = Obat::all();

        return view('dokter.periksa-pasien.create', [
            'obats' => $obats,
            'id' => $daftarPoli->id,
            'daftarPoli' => $daftarPoli,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_daftar_poli' => 'required|integer',
            'obat_json' => 'required',
            'catatan' => 'nullable|string',
        ]);

        // Pendaftaran harus milik dokter yang sedang login. Tanpa ini dokter A
        // bisa menyimpan pemeriksaan atas pendaftaran milik dokter B.
        $daftarPoli = $this->daftarPoliMilikDokter($request->id_daftar_poli);

        // Baris obat dinormalkan lebih dulu: form mengirim [{id, jumlah}], tetapi
        // payload lama berupa daftar id tetap diterima dengan jumlah 1.
        $barisObat = $this->barisObat($request->obat_json);

        $periksa = DB::transaction(function () use ($daftarPoli, $request, $barisObat) {
            $periksa = Periksa::create([
                'id_daftar_poli' => $daftarPoli->id,
                'tgl_periksa' => now(),
                'catatan' => $request->catatan,
                // Biaya dihitung server dari harga obat x jumlah, bukan dari
                // angka yang dikirim klien, supaya total tagihan tidak bisa
                // dipalsukan lewat devtools.
                'biaya_periksa' => $barisObat['subtotal'] + self::BIAYA_JASA,
            ]);

            foreach ($barisObat['baris'] as $baris) {
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $baris['id_obat'],
                    'jumlah' => $baris['jumlah'],
                ]);
            }

            // Pasien sudah dipanggil dan diperiksa: nomor antrian ini menjadi
            // nomor yang sedang dilayani pada jadwal tersebut.
            $daftarPoli->update(['status' => DaftarPoli::STATUS_DIPERIKSA]);

            return $periksa;
        });

        $this->siarkanAntrian($daftarPoli);

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }

    /**
     * Ubah obat_json menjadi baris obat yang tervalidasi beserta subtotalnya.
     *
     * Menerima dua bentuk:
     *   - [1, 2]                      (payload lama, jumlah dianggap 1)
     *   - [{"id":1,"jumlah":3}, ...]  (payload form sekarang)
     *
     * Id obat yang tidak ada di tabel obat ditolak lewat validasi, bukan
     * dibiarkan masuk lalu gagal di foreign key.
     *
     * @return array{baris: array<int, array{id_obat: int, jumlah: int}>, subtotal: int}
     */
    private function barisObat(string $obatJson): array
    {
        $data = json_decode($obatJson, true);

        if (! is_array($data)) {
            throw ValidationException::withMessages([
                'obat_json' => 'Format daftar obat tidak dikenali.',
            ]);
        }

        $baris = [];
        $harga = [];
        $subtotal = 0;

        foreach ($data as $item) {
            $idObat = is_array($item) ? ($item['id'] ?? null) : $item;
            $jumlah = is_array($item) ? ($item['jumlah'] ?? 1) : 1;

            $idObat = filter_var($idObat, FILTER_VALIDATE_INT);
            $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

            if ($idObat === false || $jumlah === false || $jumlah < 1) {
                throw ValidationException::withMessages([
                    'obat_json' => 'Jumlah obat harus bilangan bulat minimal 1.',
                ]);
            }

            $obat = Obat::find($idObat);

            if (! $obat) {
                throw ValidationException::withMessages([
                    'obat_json' => 'Ada obat yang tidak terdaftar pada daftar obat.',
                ]);
            }

            // Satu obat hanya boleh muncul sekali; jumlahnya digabung supaya
            // baris resep tidak terduplikasi.
            if (isset($baris[$idObat])) {
                $baris[$idObat]['jumlah'] += $jumlah;
            } else {
                $baris[$idObat] = ['id_obat' => (int) $idObat, 'jumlah' => (int) $jumlah];
                $harga[$idObat] = (int) $obat->harga;
            }
        }

        // Harga sudah diambil saat validasi, jadi tidak ada query ulang di sini.
        foreach ($baris as $idObat => $item) {
            $subtotal += $harga[$idObat] * $item['jumlah'];
        }

        return ['baris' => array_values($baris), 'subtotal' => $subtotal];
    }

    /**
     * Siarkan nomor antrian terbaru untuk jadwal pendaftaran ini.
     *
     * Dipisah supaya kegagalan broadcast (mis. Reverb belum dijalankan) tidak
     * membatalkan penyimpanan pemeriksaan yang sudah tersimpan.
     */
    private function siarkanAntrian(DaftarPoli $daftarPoli): void
    {
        $jadwal = $daftarPoli->jadwalPeriksa;

        if (! $jadwal) {
            return;
        }

        try {
            AntrianDiperbarui::dispatch(
                $jadwal->id,
                $jadwal->dokter?->id_poli,
                $jadwal->fresh()->nomorDilayani(),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Ambil pendaftaran poli yang jadwalnya milik dokter yang sedang login.
     * Menghasilkan 404 bila pendaftaran tidak ada atau milik dokter lain,
     * sehingga keberadaan data dokter lain tidak ikut terbocorkan.
     */
    private function daftarPoliMilikDokter($id): DaftarPoli
    {
        return DaftarPoli::whereKey($id)
            ->whereHas('jadwalPeriksa', function ($query) {
                $query->where('id_dokter', Auth::id());
            })
            ->firstOrFail();
    }
}
