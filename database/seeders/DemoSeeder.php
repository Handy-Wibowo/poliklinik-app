<?php

namespace Database\Seeders;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder data demo sintetis.
 *
 * Membuat data contoh untuk seluruh tabel agar setiap fitur pada soal
 * Fast Track Web Developer punya sesuatu untuk ditampilkan saat demo:
 * dashboard pasien, antrian real-time, notifikasi, riwayat pendaftaran,
 * export excel, dan upload bukti pembayaran.
 *
 * Seeder ini idempotent: aman dijalankan berulang kali tanpa membuat
 * data ganda. Seluruh data bersifat fiktif (nama, alamat, nomor telepon
 * dan KTP dibuat oleh Faker), bukan data pasien sungguhan.
 */
class DemoSeeder extends Seeder
{
    /** Password akun demo, seragam per role agar mudah dipakai saat demo. */
    private const PASSWORD_DOKTER = 'dokter';

    private const PASSWORD_PASIEN = 'pasien';

    public function run(): void
    {
        $polis = $this->seedPoli();
        $dokters = $this->seedDokter($polis);
        $pasiens = $this->seedPasien();
        $this->backfillNoRm();
        $obats = $this->seedObat();
        $jadwals = $this->seedJadwal($dokters);
        $this->seedDaftarPoli($pasiens, $jadwals, $obats);
        $this->seedNotifikasi($pasiens, $dokters);
    }

    /**
     * Melengkapi nomor rekam medis pasien yang masih kosong.
     *
     * Halaman pendaftaran poli menampilkan no_rm, sehingga pasien tanpa
     * no_rm akan melihat kolom kosong. Nomor dibuat dari tahun-bulan
     * ditambah urutan, mengikuti pola yang dipakai AuthController.
     */
    private function backfillNoRm(): void
    {
        $tanpaRm = User::where('role', 'pasien')->whereNull('no_rm')->orderBy('id')->get();

        if ($tanpaRm->isEmpty()) {
            return;
        }

        $urutan = (int) User::whereNotNull('no_rm')
            ->selectRaw('MAX(CAST(SUBSTRING_INDEX(no_rm, "-", -1) AS UNSIGNED)) AS max_urut')
            ->value('max_urut');

        foreach ($tanpaRm as $pasien) {
            $urutan++;
            $pasien->update([
                'no_rm' => date('Ym').'-'.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT),
            ]);
        }
    }

    /**
     * @return array<string, Poli>
     */
    private function seedPoli(): array
    {
        $data = [
            'Poli Umum' => 'Pelayanan pemeriksaan kesehatan umum dan rujukan awal.',
            'Poli Gigi' => 'Pelayanan kesehatan gigi dan mulut.',
            'Poli Anak' => 'Pelayanan kesehatan anak dan imunisasi.',
            'Poli Kandungan' => 'Pelayanan kesehatan ibu dan kandungan.',
            'Poli Penyakit Dalam' => 'Pelayanan penyakit dalam dan konsultasi lanjutan.',
            'Poli Mata' => 'Pelayanan kesehatan mata dan pemeriksaan visus.',
        ];

        $result = [];
        foreach ($data as $nama => $keterangan) {
            $result[$nama] = Poli::firstOrCreate(
                ['nama_poli' => $nama],
                ['keterangan' => $keterangan]
            );
        }

        return $result;
    }

    /**
     * @param  array<string, Poli>  $polis
     * @return array<int, User>
     */
    private function seedDokter(array $polis): array
    {
        $data = [
            ['dr. Andi Pratama', 'Poli Umum'],
            ['dr. Siti Rahayu', 'Poli Anak'],
            ['drg. Budi Santoso', 'Poli Gigi'],
            ['dr. Maya Kusuma', 'Poli Kandungan'],
            ['dr. Rizky Hidayat', 'Poli Penyakit Dalam'],
            ['dr. Dewi Lestari', 'Poli Mata'],
        ];

        $dokters = [];
        foreach ($data as $i => [$nama, $poli]) {
            $dokters[] = User::firstOrCreate(
                ['email' => 'dokter'.($i + 1).'@demo.local'],
                [
                    'nama' => $nama,
                    'alamat' => 'Jl. Kesehatan No. '.($i + 1).', Semarang',
                    'no_ktp' => '3374'.str_pad((string) ($i + 1), 12, '0', STR_PAD_LEFT),
                    'no_hp' => '0812'.str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
                    'role' => 'dokter',
                    'id_poli' => $polis[$poli]->id,
                    'password' => Hash::make(self::PASSWORD_DOKTER),
                ]
            );
        }

        return $dokters;
    }

    /**
     * @return array<int, User>
     */
    private function seedPasien(): array
    {
        $nama = [
            'Ahmad Fauzi', 'Bunga Citra', 'Chandra Wijaya', 'Dian Permata',
            'Eko Nugroho', 'Fitri Handayani', 'Galih Saputra', 'Hesti Wulandari',
            'Indra Gunawan', 'Jihan Aulia', 'Kurniawan Adi', 'Lestari Ningsih',
            'Muhammad Rizal', 'Nadia Safira', 'Oscar Pratama', 'Putri Amelia',
            'Rangga Saputra', 'Sari Dewi', 'Taufik Hidayat', 'Umi Kalsum',
        ];

        $pasiens = [];
        foreach ($nama as $i => $n) {
            $pasiens[] = User::firstOrCreate(
                ['email' => 'pasien'.($i + 1).'@demo.local'],
                [
                    'nama' => $n,
                    'alamat' => 'Jl. Melati No. '.($i + 1).', Semarang',
                    'no_ktp' => '3374'.str_pad((string) ($i + 101), 12, '0', STR_PAD_LEFT),
                    'no_hp' => '0856'.str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
                    'no_rm' => '202610-'.str_pad((string) ($i + 101), 3, '0', STR_PAD_LEFT),
                    'role' => 'pasien',
                    'password' => Hash::make(self::PASSWORD_PASIEN),
                ]
            );
        }

        return $pasiens;
    }

    /**
     * @return array<int, Obat>
     */
    private function seedObat(): array
    {
        $data = [
            ['Paracetamol', 'Tablet 500 mg', 5000, 120],
            ['Amoxicillin', 'Kapsul 500 mg', 12000, 80],
            ['Ibuprofen', 'Tablet 400 mg', 8000, 95],
            ['Antasida DOEN', 'Tablet', 4000, 150],
            ['Cetirizine', 'Tablet 10 mg', 6500, 70],
            ['Omeprazole', 'Kapsul 20 mg', 15000, 45],
            ['Metformin', 'Tablet 500 mg', 9000, 60],
            ['Amlodipine', 'Tablet 5 mg', 11000, 55],
            ['Salbutamol', 'Tablet 2 mg', 7000, 40],
            ['Dexamethasone', 'Tablet 0,5 mg', 5500, 85],
            ['Vitamin B Complex', 'Tablet', 6000, 200],
            ['OBH Combi', 'Sirup 60 ml', 18000, 35],
            ['Betadine', 'Larutan 15 ml', 22000, 25],
            ['Povidone Iodine', 'Larutan 60 ml', 35000, 18],
            ['Handsanitizer', 'Gel 100 ml', 25000, 50],
        ];

        $obats = [];
        foreach ($data as [$nama, $kemasan, $harga, $stok]) {
            $obats[] = Obat::firstOrCreate(
                ['nama_obat' => $nama],
                ['kemasan' => $kemasan, 'harga' => $harga, 'stok' => $stok]
            );
        }

        return $obats;
    }

    /**
     * @param  array<int, User>  $dokters
     * @return array<int, JadwalPeriksa>
     */
    private function seedJadwal(array $dokters): array
    {
        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $jam = [
            ['08:00:00', '12:00:00'],
            ['13:00:00', '16:00:00'],
            ['16:00:00', '19:00:00'],
        ];

        $jadwals = [];
        foreach ($dokters as $i => $dokter) {
            // Setiap dokter mendapat dua jadwal pada hari yang berbeda.
            foreach ([0, 1] as $offset) {
                [$mulai, $selesai] = $jam[($i + $offset) % count($jam)];
                $jadwals[] = JadwalPeriksa::firstOrCreate(
                    [
                        'id_dokter' => $dokter->id,
                        'hari' => $hari[($i * 2 + $offset) % count($hari)],
                        'jam_mulai' => $mulai,
                    ],
                    ['jam_selesai' => $selesai]
                );
            }
        }

        return $jadwals;
    }

    /**
     * @param  array<int, User>  $pasiens
     * @param  array<int, JadwalPeriksa>  $jadwals
     * @param  array<int, Obat>  $obats
     */
    private function seedDaftarPoli(array $pasiens, array $jadwals, array $obats): void
    {
        $keluhan = [
            'Demam dan batuk sejak tiga hari',
            'Nyeri pada gigi belakang',
            'Sakit kepala berulang',
            'Kontrol tekanan darah rutin',
            'Gatal pada kulit tangan',
            'Nyeri lambung setelah makan',
            'Mata merah dan berair',
            'Pemeriksaan kehamilan rutin',
        ];

        // nomor antrian dihitung per jadwal, bukan per poli.
        $antrianPerJadwal = [];

        foreach ($jadwals as $jadwal) {
            // 3 sampai 6 pendaftar per jadwal, ditentukan oleh id jadwal
            // supaya jumlahnya sama setiap kali seeder dijalankan ulang.
            $jumlah = 3 + ($jadwal->id % 4);

            for ($n = 1; $n <= $jumlah; $n++) {
                // Pemilihan pasien deterministik agar seeder idempotent:
                // pasangan (jadwal, no_antrian) selalu menunjuk pasien yang sama.
                $pasien = $pasiens[($jadwal->id * 7 + $n) % count($pasiens)];
                $antrianPerJadwal[$jadwal->id] = ($antrianPerJadwal[$jadwal->id] ?? 0) + 1;

                // Distribusi status: sebagian besar selesai, sisanya diperiksa/menunggu.
                $status = match (true) {
                    $n <= $jumlah - 2 => DaftarPoli::STATUS_SELESAI,
                    $n === $jumlah - 1 => DaftarPoli::STATUS_DIPERIKSA,
                    default => DaftarPoli::STATUS_MENUNGGU,
                };

                $daftar = DaftarPoli::firstOrCreate(
                    [
                        'id_pasien' => $pasien->id,
                        'id_jadwal' => $jadwal->id,
                        'no_antrian' => $antrianPerJadwal[$jadwal->id],
                    ],
                    [
                        'keluhan' => $keluhan[array_rand($keluhan)],
                        'status' => $status,
                    ]
                );

                // Hanya pendaftaran yang sudah diperiksa yang punya baris periksa.
                if ($status === DaftarPoli::STATUS_MENUNGGU) {
                    continue;
                }

                if ($daftar->periksas()->exists()) {
                    continue;
                }

                $this->buatPeriksa($daftar, $status, $obats);
            }
        }
    }

    /**
     * @param  array<int, Obat>  $obats
     */
    private function buatPeriksa(DaftarPoli $daftar, string $statusAntrian, array $obats): void
    {
        // Biaya jasa dokter tetap, ditambah subtotal obat.
        $biayaJasa = 150000;
        $dipilih = collect($obats)->random(random_int(1, 3));
        $subtotal = $dipilih->sum('harga');

        // Status pembayaran mengikuti status antrian.
        $statusPembayaran = match ($statusAntrian) {
            DaftarPoli::STATUS_SELESAI => Periksa::STATUS_LUNAS,
            default => collect([Periksa::STATUS_BELUM, Periksa::STATUS_MENUNGGU])->random(),
        };

        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now()->subDays(random_int(1, 20)),
            'catatan' => 'Pasien dianjurkan istirahat cukup dan kontrol kembali bila keluhan berlanjut.',
            'biaya_periksa' => $biayaJasa + $subtotal,
            'status_pembayaran' => $statusPembayaran,
        ]);

        foreach ($dipilih as $obat) {
            DetailPeriksa::create([
                'id_periksa' => $periksa->id,
                'id_obat' => $obat->id,
            ]);
        }

        // Sebagian bukti pembayaran sudah diunggah, menunggu verifikasi admin.
        if ($statusPembayaran === Periksa::STATUS_MENUNGGU) {
            $periksa->update([
                'bukti_pembayaran' => 'bukti-pembayaran/demo-'.$periksa->id.'.jpg',
            ]);
        }

        if ($statusPembayaran === Periksa::STATUS_LUNAS) {
            $admin = User::where('role', 'admin')->first();
            $periksa->update([
                'bukti_pembayaran' => 'bukti-pembayaran/demo-'.$periksa->id.'.jpg',
                'diverifikasi_pada' => now()->subDays(random_int(0, 5)),
                'diverifikasi_oleh' => $admin?->id,
            ]);
        }
    }

    /**
     * Notifikasi demo untuk dua jenis penerima sesuai ketentuan soal.
     *
     * @param  array<int, User>  $pasiens
     * @param  array<int, User>  $dokters
     */
    private function seedNotifikasi(array $pasiens, array $dokters): void
    {
        // Notifikasi pasien: pembayaran sudah diverifikasi (lunas).
        $lunas = Periksa::where('status_pembayaran', Periksa::STATUS_LUNAS)
            ->with('daftarPoli')
            ->limit(5)
            ->get();

        foreach ($lunas as $periksa) {
            $pasien = $periksa->daftarPoli?->pasien;
            if (! $pasien) {
                continue;
            }

            if ($pasien->notifications()->where('type', 'App\\Notifications\\PembayaranLunas')->exists()) {
                continue;
            }

            $pasien->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\PembayaranLunas',
                'data' => [
                    'judul' => 'Pembayaran terverifikasi',
                    'pesan' => 'Pembayaran Anda telah diverifikasi admin. Status: lunas.',
                    'id_periksa' => $periksa->id,
                ],
                'read_at' => null,
            ]);
        }

        // Notifikasi dokter: pasien mengunggah bukti pembayaran.
        $menunggu = Periksa::where('status_pembayaran', Periksa::STATUS_MENUNGGU)
            ->with('daftarPoli.jadwalPeriksa')
            ->limit(5)
            ->get();

        foreach ($menunggu as $periksa) {
            $dokterId = $periksa->daftarPoli?->jadwalPeriksa?->id_dokter;
            $dokter = $dokters[0] ?? null;

            if ($dokterId) {
                $dokter = User::find($dokterId) ?? $dokter;
            }

            if (! $dokter) {
                continue;
            }

            if ($dokter->notifications()->where('type', 'App\\Notifications\\BuktiPembayaranDiunggah')->exists()) {
                continue;
            }

            $dokter->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\BuktiPembayaranDiunggah',
                'data' => [
                    'judul' => 'Bukti pembayaran diunggah',
                    'pesan' => 'Pasien Anda mengunggah bukti pembayaran dan menunggu verifikasi admin.',
                    'id_periksa' => $periksa->id,
                ],
                'read_at' => null,
            ]);
        }
    }
}
