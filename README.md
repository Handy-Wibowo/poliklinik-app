# Poliklinik App

Aplikasi manajemen poliklinik berbasis **Laravel 12.69.2** dengan tiga peran pengguna
(**Admin**, **Dokter**, **Pasien**). Repositori ini adalah hasil pengerjaan tugas
*Fast Track Web Developer* — delapan fitur dinilai yang mencakup dashboard antrian
real-time, notifikasi, riwayat pendaftaran, export Excel, bukti pembayaran, dan ganti
password.

> **Status pengerjaan:** seluruh delapan fitur sudah diimplementasikan dan diuji.
> Rincian per fitur ada di [docs/FITUR.md](docs/FITUR.md), bahan presentasi di
> [docs/PRESENTASI.md](docs/PRESENTASI.md), dan ringkasan untuk pengumpulan LMS di
> [docs/SUBMISSION.md](docs/SUBMISSION.md).

---

## 1. Kebutuhan Lingkungan

| Komponen | Versi yang dipakai | Keterangan |
| --- | --- | --- |
| PHP | **8.4.27** (ZTS, x64) | Minimal 8.2. Proyek diuji pada XAMPP Windows. |
| Laravel | **12.69.2** | Lihat catatan versi di bagian 8. |
| Composer | 2.8.6 | Untuk `composer install`. |
| Node.js | 26.7.0 / npm 12.0.2 | Untuk build aset (Vite + Tailwind v4). |
| MySQL / MariaDB | MariaDB **10.4.32** | Database utama `poliklinik_db`. |
| Ekstensi PHP wajib | `zip`, `intl`, `gd`, `mbstring`, `fileinfo`, `pdo_mysql`, `openssl`, `dom`, `xmlwriter`, `simplexml`, `curl` | `zip` **wajib** untuk export Excel (PhpSpreadsheet). |

Ekstensi `sockets`, `pcntl`, dan `posix` **tidak diperlukan**. Laravel Reverb berjalan
di atas `stream_socket_server` / `stream_select` yang selalu tersedia di PHP Windows.

---

## 2. Instalasi

```bash
# 1. Dependensi PHP
composer install

# 2. Dependensi frontend
npm install

# 3. Konfigurasi environment
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

# 4. Sesuaikan kredensial database di .env
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=poliklinik_db
#    DB_USERNAME=root
#    DB_PASSWORD=

# 5. Skema + data demo
php artisan migrate
php artisan db:seed

# 6. Build aset
npm run build
```

`.env.example` **tidak memuat rahasia apa pun** — `APP_KEY` kosong, `DB_PASSWORD`
kosong, dan seluruh kredensial harus diisi sendiri. Berkas `.env` asli tidak pernah
di-commit (sudah ada di `.gitignore`).

---

## 3. Menjalankan Aplikasi

Aplikasi memerlukan **tiga proses** yang berjalan bersamaan saat demonstrasi:

```bash
# Terminal 1 — web server
php artisan serve

# Terminal 2 — WebSocket server untuk antrian real-time (fitur 4)
php artisan reverb:start --host=127.0.0.1 --port=8080

# Terminal 3 (opsional) — auto-reload aset saat mengembangkan tampilan
npm run dev
```

Buka <http://127.0.0.1:8000>.

Tanpa Terminal 2 aplikasi **tetap berfungsi**: nomor antrian yang sedang dilayani
sudah dirender di server, hanya pembaruan otomatis tanpa reload yang tidak aktif.
Ini desain *progressive enhancement* yang disengaja (lihat bagian 7).

### Data demo

`php artisan db:seed` menjalankan `UserSeeder` lalu `DemoSeeder`. Seeder demo
**idempoten** — boleh dijalankan berulang tanpa menggandakan data.

| Tabel | Jumlah baris |
| --- | --- |
| `poli` | 6 |
| `users` | 31 (3 akun uji + 6 dokter demo + 20 pasien demo + 2 admin) |
| `jadwal_periksa` | 14 |
| `obat` | 16 |
| `daftar_poli` | 54 |
| `periksa` | 42 |
| `detail_periksa` | 82 |
| `notifications` | 8 |

### Akun untuk demonstrasi

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@gmail.com` | `admin` |
| Dokter | `dokter@gmail.com` | `dokter` |
| Pasien | `pasien@gmail.com` | `pasien` |
| Dokter demo | `dokter1@demo.local` … `dokter6@demo.local` | `dokter` |
| Pasien demo | `pasien1@demo.local` … `pasien20@demo.local` | `pasien` |

Password seluruh akun **seragam per role**: semua akun ber-role dokter memakai
`dokter`, semua akun ber-role pasien memakai `pasien`. Aturan itu diterapkan
oleh `SeragamkanPasswordSeeder` (dipanggil terakhir oleh `DatabaseSeeder`), jadi
`php artisan db:seed` selalu menyisakan keadaan yang sama. Akun admin tidak
disentuh oleh seeder tersebut.

Seluruh akun di atas adalah **data sintetis** untuk demonstrasi, bukan data pasien
nyata.

---

## 4. Struktur Fitur

| # | Fitur | Peran | Route utama |
| --- | --- | --- | --- |
| 1 | Dashboard pasien + antrian | Pasien | `pasien.dashboard` |
| 2 | Notifikasi (dropdown lonceng + halaman penuh) | Semua | `notifikasi.index` |
| 3 | Riwayat pendaftaran poli | Pasien | `riwayat-pendaftaran.index` |
| 4 | Antrian real-time (Reverb + Echo) | Pasien | kanal publik `antrian` |
| 5 | Export Excel | Admin, Dokter | `admin.export.*`, `dokter.export.*` |
| 6 | Upload bukti pembayaran | Pasien, Admin | `pembayaran.*`, `admin.pembayaran.*` |
| 7 | Ganti password | Semua | `profile.edit`, `profile.update` |

Total **70 route** terdaftar (`php artisan route:list`).

---

## 5. Pengujian

```bash
php artisan test
```

Hasil terakhir:

```
Tests:    165 passed (548 assertions)
Duration: 23.88s
```

23 berkas uji di `tests/Feature` (ditambah 1 di `tests/Unit`). Uji berjalan di
SQLite `:memory:` sesuai `phpunit.xml`, sehingga **tidak menyentuh database
development**. Setiap fitur memiliki berkas uji tersendiri:

`ProfilePasswordTest`, `ObatStokTest`, `AdminExportTest`, `DokterExportTest`,
`PembayaranTest`, `NotifikasiTest`, `NotifikasiDropdownTest`, `AntrianStatusTest`,
`PasienDashboardTest`, `AntrianBroadcastTest`, `RiwayatPendaftaranTest`,
`PeriksaPasienScopeTest`, `PeriksaPasienStoreTest`, `PeriksaPasienViewTest`,
`PeriksaPasienIdDaftarPoliProbeTest`, `JadwalPeriksaScopeTest`, `HeaderNamaTest`,
`SidebarRoleMenuTest`, `SeragamkanPasswordTest`, `PendaftaranAktifTest`,
`NomorDipanggilTest`, `DaftarPoliJadwalPoliTest`, `ExampleTest`.

Hasil terakhir: **165 tes lulus, 548 assertion**.

---

## 6. Migrasi Database

Lima migrasi ditambahkan di atas skema awal (semuanya **aditif**, tidak ada kolom
yang dihapus):

| Berkas | Perubahan |
| --- | --- |
| `2026_10_22_130001_add_stok_to_obat_table.php` | `obat.stok` integer default 0 |
| `2026_10_22_130002_add_pembayaran_to_periksa_table.php` | `periksa.status_pembayaran` (belum/menunggu/lunas), `bukti_pembayaran`, `diverifikasi_pada`, `diverifikasi_oleh` |
| `2026_10_22_130003_add_status_to_daftar_poli_table.php` | `daftar_poli.status` (menunggu/diperiksa/selesai) |
| `2026_10_22_123807_create_notifications_table.php` | Tabel `notifications` standar Laravel |
| `2026_10_22_140001_add_jumlah_to_detail_periksa_table.php` | `detail_periksa.jumlah` unsigned integer default 1 |

---

## 7. Batasan Teknis yang Diterapkan

1. **Antrian per jadwal, bukan per poli.** `no_antrian` sejak awal dihitung per
   `jadwal_periksa`. Tampilan per poli di dashboard diturunkan dengan mengelompokkan
   jadwal berdasarkan `dokter.id_poli`, bukan dengan kolom baru.
2. **Nomor dilayani = `MAX(no_antrian)`** di antara baris berstatus `diperiksa` atau
   `selesai`. Nilainya monoton dan tidak pernah mundur saat status berubah.
3. **Satu pasien hanya boleh punya satu pendaftaran aktif.** Diperiksa di
   `PoliController@submit` sebelum membuat baris; pasien boleh mendaftar lagi hanya
   setelah pemeriksaan sebelumnya berstatus `selesai`.
4. **Nomor antrian dihitung di dalam transaksi** dengan `lockForUpdate()` dan `MAX+1`,
   sehingga dua pendaftaran bersamaan tidak menghasilkan nomor kembar.
5. **Bukti pembayaran disimpan di disk `local`** (`storage/app/private/bukti-pembayaran`)
   dan disajikan lewat route ber-otorisasi. `storage:link` **tidak dijalankan**, jadi
   berkas tidak dapat diakses langsung dari URL publik.
6. **Notifikasi memakai channel `database` dan tidak di-queue**, sehingga
   `QUEUE_CONNECTION=sync` sudah cukup dan tidak perlu `queue:work`.
7. **Satu event = satu notifikasi.** Verifikasi ulang pada tagihan yang sudah lunas
   berhenti lebih awal sehingga tidak membuat notifikasi ganda.
8. **Lonceng notifikasi adalah dropdown, bukan tautan.** Lima notifikasi terbaru
   disuntikkan lewat view composer di `AppServiceProvider`, panel memakai `<details>`
   sehingga tetap berfungsi tanpa JavaScript, dan parameter `kembali` dibatasi ke URL
   internal aplikasi (mencegah open redirect).
9. **Broadcast bersifat publik tanpa identitas**: kanal `antrian` hanya mengirim
   `{id_jadwal, id_poli, nomor}` — tidak ada nama, `no_rm`, atau email pasien.
10. **Kegagalan broadcast tidak membatalkan data klinis.** Pemanggilan event dibungkus
   `try/catch` + `report()`, sehingga Reverb yang mati tidak me-rollback pemeriksaan.
11. **Export dibatasi sesuai peran.** Export dokter mengambil `id_dokter` dari sesi
    (`$request->user()->id`), bukan dari parameter request, sehingga tidak dapat
    dipakai melihat data dokter lain.
12. **Route export dideklarasikan sebelum route resource**, agar tidak tertelan
    wildcard `admin/dokter/{dokter}`.
13. **Password disimpan hashed** lewat cast `'password' => 'hashed'` dan validasi
    `current_password`, `min:8`, `confirmed`, `different:current_password` di
    `UpdatePasswordRequest`.
14. **Jumlah obat dicatat per baris resep.** `detail_periksa.jumlah` (default 1) diisi
    dari form, dan **biaya dihitung server**: `subtotal obat (harga x jumlah) +
    Rp 150.000`, bukan angka kiriman klien — `biaya_periksa` tidak lagi diterima dari
    request sehingga tagihan tidak bisa diturunkan lewat devtools.
15. **Payload obat menerima dua bentuk.** `[{"id":1,"jumlah":3}]` dari form sekarang,
    dan `[1,2]` (payload lama) tetap diterima dengan jumlah 1. Id obat yang tidak
    terdaftar atau jumlah < 1 ditolak sebagai error validasi `obat_json`.

---

## 8. Catatan Versi Laravel

Dokumen soal menyebut aplikasi "dibangun menggunakan Laravel 13". Repositori ini
berjalan di **Laravel 12.69.2** karena `composer.json` sejak awal mengunci
`laravel/framework ^12.0`. Tidak ada fitur pada delapan soal yang memerlukan API
Laravel 13, sehingga **tidak dilakukan upgrade** — keputusan ini diambil agar
pekerjaan yang sudah ada (dan riwayat commit-nya) tidak perlu ditulis ulang.

---

## 9. Dokumentasi Lain

| Berkas | Isi |
| --- | --- |
| [docs/FITUR.md](docs/FITUR.md) | Penjelasan, cara pakai, dan batasan tiap fitur |
| [docs/PRESENTASI.md](docs/PRESENTASI.md) | Urutan demo 15 menit + bahan QnA |
| [docs/CHECKLIST.md](docs/CHECKLIST.md) | Checklist kepatuhan terhadap soal |
| [docs/SUBMISSION.md](docs/SUBMISSION.md) | Sumber dokumen pengumpulan LMS |
| [docs/submission.pdf](docs/submission.pdf) | Dokumen pengumpulan (PDF) |
| [docs/IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md) | Rencana kerja C1–C14 |
