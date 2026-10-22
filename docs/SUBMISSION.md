---
title: "Tugas Fast Track Web Developer - Poliklinik App"
author: "Handy Wibowo Wahyunudin - A11.2023.15007"
date: "2026"
geometry: margin=2cm
fontsize: 11pt
header-includes: |
  \usepackage{longtable,booktabs,array}
  \usepackage{etoolbox}
  \AtBeginEnvironment{longtable}{\small}
  \setlength{\LTpre}{0pt}
  \setlength{\LTpost}{0pt}
  \usepackage{fvextra}
  \DefineVerbatimEnvironment{Highlighting}{Verbatim}{breaklines,commandchars=\\\{\}}
---

# Tugas Fast Track Web Developer

## Poliklinik App

**Nama:** Handy Wibowo Wahyunudin
**NIM:** A11.2023.15007
**Repositori GitHub:** <https://github.com/Handy-Wibowo/poliklinik-app>
**Branch:** `fast-track-assignment`

> Catatan: nama dan NIM diambil dari berkas tugas yang sudah ada di folder kerja
> (`A11.2023.15007_HANDY WIBOWO WAHYUNUDIN_Assignment_CRUD.pdf`). Periksa kembali
> sebelum dikumpulkan.

---

## 1. Ringkasan Aplikasi

Aplikasi manajemen poliklinik berbasis **Laravel 12.69.2** dengan tiga peran pengguna:

- **Admin** - mengelola data poli, dokter, pasien, obat, memverifikasi pembayaran.
- **Dokter** - mengelola jadwal periksa, memeriksa pasien, melihat riwayat pasien.
- **Pasien** - mendaftar poli, melihat antrian, mengunggah bukti pembayaran, melihat
  riwayat pendaftaran.

Delapan fitur pada dokumen soal telah diimplementasikan, diuji dengan **165 tes
otomatis (548 assertion)**, dan dipecah menjadi **26 commit lokal** dengan satu commit
per fitur.

### Tumpukan teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 12.69.2, PHP 8.4.27 |
| Database | MySQL / MariaDB 10.4.32 |
| Frontend | Blade, Tailwind CSS v4, DaisyUI 5, Vite 8 |
| Export Excel | phpoffice/phpspreadsheet 5.10 |
| WebSocket | Laravel Reverb 1.12 + Laravel Echo 2.6 + pusher-js 8.6 |
| Pengujian | PHPUnit 11.5 (SQLite `:memory:`) |

---

## 2. Cara Menjalankan

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* pada .env
php artisan migrate
php artisan db:seed
npm run build

php artisan serve                                  # terminal 1
php artisan reverb:start --host=127.0.0.1 --port=8080   # terminal 2
```

Buka <http://127.0.0.1:8000>.

### Akun demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@gmail.com` | `admin` |
| Dokter | `dokter@gmail.com` | `dokter` |
| Pasien | `pasien@gmail.com` | `pasien` |
| Dokter demo | `dokter1@demo.local` ... `dokter6@demo.local` | `dokter` |
| Pasien demo | `pasien1@demo.local` ... `pasien20@demo.local` | `pasien` |

Password seluruh akun **seragam per role** (dokter -> `dokter`, pasien ->
`pasien`), diterapkan oleh `SeragamkanPasswordSeeder` yang dipanggil terakhir
oleh `DatabaseSeeder`. Akun admin tidak ikut diubah.

Seluruh data adalah **data sintetis** hasil `DemoSeeder`, bukan data pasien nyata.

---

## 3. Dokumentasi per Fitur

### 3.1 Dashboard Pasien

**Penjelasan.** Dashboard pasien menampilkan banner antrian aktif (poli, dokter, hari
dan jam periksa, nomor antrian pasien, serta nomor yang sedang dilayani) dan tabel
seluruh jadwal poliklinik dengan nomor yang sedang dilayani pada masing-masing jadwal.

**Cara pakai.** Login sebagai pasien -> halaman dashboard langsung terbuka. Bila tidak
ada pendaftaran aktif, banner diganti pesan kosong beserta tombol pendaftaran.

**Batasan teknis yang diterapkan.**

- Banner hanya muncul untuk status `menunggu` / `diperiksa`; status `selesai` dianggap
  tidak aktif.
- Nomor dilayani = `MAX(no_antrian)` di antara baris berstatus `diperiksa` atau
  `selesai`; nilainya monoton dan tidak pernah mundur.
- Seluruh nomor dilayani diambil dengan satu query agregat `GROUP BY id_jadwal`,
  bukan satu query per baris (diuji dengan batas jumlah query).
- Antrian dihitung per **jadwal periksa**; tampilan per poli diturunkan dengan
  mengelompokkan jadwal berdasarkan poli dokter.
- Pasien hanya boleh memiliki satu pendaftaran aktif; nomor antrian dihitung di dalam
  transaksi dengan `lockForUpdate()` dan `MAX+1` sehingga tidak pernah kembar.

**Berkas:** `app/Http/Controllers/Pasien/DashboardController.php`,
`resources/views/pasien/dashboard.blade.php`,
`app/Models/JadwalPeriksa.php` (`nomorDilayani()`)

---

### 3.2 Notifikasi

**Penjelasan.** Notifikasi memakai kelas `Notification` bawaan Laravel dengan channel
`database`. Dua jenis notifikasi: pasien diberi tahu saat pembayarannya diverifikasi
lunas oleh admin, dan dokter diberi tahu saat pasien yang ia periksa mengunggah bukti
pembayaran.

**Cara pakai.** Ikon lonceng di navbar menampilkan jumlah belum dibaca dan membuka
**dropdown** berisi lima notifikasi terbaru, sehingga pengguna tidak meninggalkan halaman
yang sedang dibuka. Di dalam dropdown tersedia tombol tandai dibaca per notifikasi dan
tandai semua dibaca; keduanya mengembalikan pengguna ke halaman asal. Tautan "Lihat semua
notifikasi" membuka halaman penuh dengan daftar lengkap (terbaru lebih dulu, yang belum
dibaca ditandai).

**Batasan teknis yang diterapkan.**

- Channel hanya `database` dan **tidak di-queue**, sehingga `QUEUE_CONNECTION=sync`
  cukup dan `queue:work` tidak perlu dijalankan.
- **Satu event = satu notifikasi**: verifikasi ulang pada tagihan yang sudah lunas
  berhenti lebih awal sehingga tidak membuat notifikasi ganda (dibuktikan dengan uji
  mutasi).
- Semua akses melalui `$request->user()->notifications()`, sehingga pengguna hanya
  dapat melihat dan menandai notifikasinya sendiri; notifikasi milik orang lain
  menghasilkan 404 agar keberadaannya tidak bocor.
- Notifikasi hanya muncul saat halaman dimuat (real-time hanya diwajibkan untuk
  antrian).
- Dropdown memakai elemen `<details>` sehingga tetap terbuka tanpa JavaScript; data
  lima notifikasi terbaru disuntikkan view composer di `AppServiceProvider`, dan
  parameter `kembali` dibatasi ke URL internal aplikasi (mencegah open redirect).

**Berkas:** `app/Notifications/PembayaranLunas.php`,
`app/Notifications/BuktiPembayaranDiunggah.php`,
`app/Http/Controllers/NotificationController.php`,
`app/Providers/AppServiceProvider.php` (view composer dropdown),
`resources/views/components/partials/header.blade.php` (lonceng + dropdown),
`resources/views/notifikasi/index.blade.php`

---

### 3.3 Riwayat Pendaftaran Poli

**Penjelasan.** Halaman berisi seluruh pendaftaran poli milik pasien yang sedang login,
terbaru lebih dulu, dengan tombol Detail untuk pendaftaran yang sudah diperiksa.

**Cara pakai.** Login sebagai pasien -> menu sidebar **Riwayat Pendaftaran**. Tabel
menampilkan poli, dokter, tanggal jadwal, nomor antrian, dan status. Klik **Detail**
untuk melihat catatan dokter, daftar obat, dan total biaya.

**Batasan teknis yang diterapkan.**

- Relasi di-*eager load* sehingga jumlah query tetap konstan walaupun baris bertambah
  (diuji dengan batas jumlah query).
- Detail pendaftaran milik pasien lain menghasilkan 404, bukan 403, agar keberadaan
  data pasien lain tidak dapat ditebak.
- Daftar dipaginasi 15 baris per halaman.

**Berkas:** `app/Http/Controllers/Pasien/RiwayatPendaftaranController.php`,
`resources/views/pasien/riwayat-pendaftaran/{index,show}.blade.php`

---

### 3.4 Sistem Antrian Real-Time

**Penjelasan.** Nomor antrian yang sedang dilayani pada dashboard pasien diperbarui
tanpa memuat ulang halaman, menggunakan **Laravel Reverb** sebagai WebSocket server dan
**Laravel Echo** di sisi frontend.

**Cara pakai.** Jalankan `php artisan reverb:start`. Buka dashboard pasien di satu
jendela dan lakukan pemeriksaan sebagai dokter di jendela lain; angka "Sedang
Dilayani" berubah seketika.

**Batasan teknis yang diterapkan.**

- Event mengimplementasikan `ShouldBroadcastNow` sehingga langsung dikirim tanpa
  worker queue.
- Kanal bersifat publik dan hanya membawa `{id_jadwal, id_poli, nomor}` - tidak ada
  nama, nomor rekam medis, atau email pasien.
- **Progressive enhancement**: nomor dilayani sudah dirender di server, sehingga tanpa
  Reverb halaman tetap benar; JavaScript hanya menambal angka yang berubah.
- Kegagalan broadcast dibungkus `try/catch` + `report()` sehingga Reverb yang mati
  tidak membatalkan penyimpanan data pemeriksaan.
- Terbukti berjalan di Windows: server bind `127.0.0.1:8080`, koneksi WebSocket
  berhasil upgrade (HTTP 101), dan klien menerima frame
  `{"event":"antrian.diperbarui","data":"{\"id_jadwal\":4242,\"id_poli\":7,\"nomor\":33}","channel":"antrian"}`.

**Berkas:** `app/Events/AntrianDiperbarui.php`, `resources/js/{echo,antrian}.js`,
`config/{reverb,broadcasting}.php`, `routes/channels.php`

---

### 3.5 Export Excel

**Penjelasan.** Tombol **Export Excel** menghasilkan berkas `.xlsx` asli pada lima
halaman: Data Dokter, Data Pasien, dan Data Obat (Admin); Jadwal Periksa dan Riwayat
Pasien (Dokter).

**Cara pakai.** Buka halaman terkait -> klik tombol hijau **Export Excel** di kanan atas.

**Batasan teknis yang diterapkan.**

- Kolom `stok` belum ada pada skema awal, sehingga ditambahkan melalui migrasi
  `add_stok_to_obat_table` agar export obat dapat memuat **harga** dan **stok** sesuai
  permintaan soal.
- Export dokter mengambil `id_dokter` dari **sesi** (`$request->user()->id`), bukan dari
  parameter request, sehingga tidak dapat dipakai melihat data dokter lain; parameter
  `?id_dokter=` diabaikan dan hal ini diuji secara eksplisit.
- Route export dideklarasikan **sebelum** `Route::resource` agar tidak tertelan wildcard
  `admin/dokter/{dokter}`.
- Berkas dikirim sebagai *streamed download* dan tidak disimpan di disk.
- Uji membaca kembali berkas hasil stream dengan `IOFactory::load()` dan memeriksa isi
  sel, sehingga terbukti berkasnya benar-benar dapat dibuka.

**Berkas:** `app/Exports/*.php`, `app/Http/Controllers/{Admin,Dokter}/ExportController.php`,
`resources/views/components/tombol-export.blade.php`

---

### 3.6 Upload Bukti Pembayaran

**Penjelasan.** Pasien melihat tagihan hasil pemeriksaan dan mengunggah foto bukti
pembayaran. Admin melihat daftar tagihan yang menunggu verifikasi, membuka bukti, lalu
menandainya lunas.

**Cara pakai.**
Pasien: menu sidebar **Pembayaran** -> pilih gambar (JPG/PNG, maks 2 MB) -> **Kirim
Bukti**; status menjadi **Menunggu Verifikasi**.
Admin: menu **Verifikasi Pembayaran** -> filter status -> **Lihat Bukti** ->
**Verifikasi**; status menjadi **Lunas** dan pasien menerima notifikasi.

**Batasan teknis yang diterapkan.**

- Bukti disimpan di disk **`local`** (`storage/app/private/bukti-pembayaran`), bukan
  disk `public`. `storage:link` tidak dijalankan, sehingga berkas tidak dapat diakses
  melalui URL publik; penyajian hanya lewat route ber-otorisasi untuk admin.
- Validasi unggahan: `required|image|mimes:jpg,jpeg,png|max:2048`.
- Pasien hanya dapat mengunggah bukti untuk tagihannya sendiri.
- Bukti tidak dapat diganti setelah tagihan berstatus lunas.
- Verifikasi tanpa bukti ditolak (HTTP 422).
- Verifikasi juga memindahkan status pendaftaran menjadi `selesai`, sehingga pasien
  boleh mendaftar poli lagi.
- Folder bukti masuk `.gitignore` agar bukti pembayaran nyata tidak pernah ter-commit.

**Berkas:** `app/Http/Controllers/Pasien/PembayaranController.php`,
`app/Http/Controllers/Admin/PembayaranController.php`,
`resources/views/{pasien,admin}/pembayaran/index.blade.php`

---

### 3.7 Ganti Password

**Penjelasan.** Halaman **Profil** dapat diakses semua peran dan berisi formulir ganti
password.

**Cara pakai.** Klik **Profil** di sidebar -> isi password lama, password baru, dan
konfirmasi -> **Simpan**. Pesan sukses muncul setelah berhasil; pesan kesalahan muncul
di bawah field yang bersangkutan bila validasi gagal.

**Batasan teknis yang diterapkan.**

- Validasi di sisi server melalui Form Request `UpdatePasswordRequest`, bukan di
  controller.
- Aturan: password lama `required|current_password`; password baru
  `required|string|min:8|confirmed|different:current_password`.
- Password disimpan sebagai hash melalui cast `'password' => 'hashed'` pada model
  `User`, bukan plaintext.
- Pengguna hanya dapat mengubah password miliknya sendiri karena controller selalu
  memakai `$request->user()`.

**Berkas:** `app/Http/Requests/UpdatePasswordRequest.php`,
`app/Http/Controllers/ProfileController.php`,
`resources/views/profile/edit.blade.php`

---

## 4. Pengujian

```
$ php artisan test
Tests:    165 passed (548 assertions)
Duration: 23.88s
```

23 berkas uji di `tests/Feature` (plus 1 di `tests/Unit`), satu berkas per fitur:

| Berkas uji | Fitur |
| --- | --- |
| `ProfilePasswordTest` | Ganti password |
| `ObatStokTest` | Kolom stok obat |
| `AdminExportTest` | Export admin |
| `DokterExportTest` | Export dokter |
| `PembayaranTest` | Bukti pembayaran |
| `NotifikasiTest` | Notifikasi |
| `NotifikasiDropdownTest` | Dropdown notifikasi di header |
| `AntrianStatusTest` | Status & nomor antrian |
| `PasienDashboardTest` | Dashboard pasien |
| `AntrianBroadcastTest` | Broadcast real-time |
| `RiwayatPendaftaranTest` | Riwayat pendaftaran |
| `PeriksaPasienScopeTest` | Batas akses dokter |
| `PeriksaPasienStoreTest` | Simpan pemeriksaan & biaya |
| `PeriksaPasienViewTest` | Tampilan form pemeriksaan |
| `PeriksaPasienIdDaftarPoliProbeTest` | Probe celah id_daftar_poli |
| `JadwalPeriksaScopeTest` | Batas akses jadwal |
| `HeaderNamaTest` | Nama pengguna di header |
| `SidebarRoleMenuTest` | Menu sidebar per peran |
| `SeragamkanPasswordTest` | Password seragam per peran |
| `PendaftaranAktifTest` | Form ditutup saat antrian aktif |
| `NomorDipanggilTest` | Label nomor dipanggil |
| `DaftarPoliJadwalPoliTest` | Filter jadwal per poli |
| `ExampleTest` | Uji bawaan Laravel |

Uji berjalan di SQLite `:memory:` sesuai `phpunit.xml`, sehingga tidak menyentuh
database development.

---

## 5. Daftar Commit Lokal

Seluruh commit berada di branch `fast-track-assignment` dan **belum di-push**.
Total **26 commit** di atas `origin/main`.

| Commit | Pesan | Fitur |
| --- | --- | --- |
| `a0f379e` | chore(deps): add spreadsheet export and reverb broadcasting foundation | Pondasi |
| `bcd8fd9` | feat(schema): add stok, payment status, queue status, and notifications tables | Pondasi |
| `16ccfe0` | feat(seed): add idempotent demo seeder covering every table | Pondasi |
| `82946d6` | docs: add implementation plan for the eight graded features | Dokumen |
| `5fea703` | fix(periksa): scope patient examination to the logged-in doctor | Perbaikan |
| `da5d96f` | fix(ui): read user name from nama column and support message flash keys | Perbaikan |
| `b33dff7` | test(jadwal-periksa): cover schedule scoping to the logged-in doctor | Perbaikan |
| `4d8a101` | feat(profile): add password change for all roles | Fitur 7 |
| `94ce0ed` | feat(inventory): add stok to obat and expose it in admin CRUD | Fitur 5 |
| `b7133cd` | feat(export): add spreadsheet export for admin data | Fitur 5 |
| `9e8442c` | feat(export): add doctor schedule and examination history exports | Fitur 5 |
| `54b1dde` | feat(payments): add payment proof upload and admin verification | Fitur 6 |
| `56a863b` | feat(notifications): add database notifications for payment events | Fitur 2 |
| `fec2ce2` | feat(queue): track queue status and served number | Fitur 1 |
| `0eb6d78` | feat(dashboard): build patient dashboard with active queue and schedule table | Fitur 1 |
| `c4737f7` | feat(queue): broadcast live queue updates with reverb and echo | Fitur 4 |
| `3bfd800` | feat(history): add patient registration history | Fitur 3 |
| `98167f2` | docs: add readme, feature documentation, and presentation material | Dokumen |
| `d84b4fb` | docs: record final verification evidence for the five tracked judgments | Dokumen |
| `f1564ad` | fix(sidebar): render role menu from the logged-in role instead of the URL prefix | Perbaikan |
| `7d074b8` | fix(daftar-poli): only offer schedules of doctors assigned to the selected poli | Perbaikan |
| `3009cfe` | feat(daftar-poli): close the registration form while a queue is still active | Fitur 1 |
| `bd5a5ba` | fix(dashboard): label the called value as a queue number and show how many numbers remain | Fitur 1 |
| `f9e2596` | feat(seed): use one password per role for every doctor and patient account | Pendukung |
| `647c890` | feat(periksa): record medicine quantity and compute the bill server-side | Pendukung |
| `ae706e1` | feat(notifications): open notifications in a header dropdown instead of leaving the page | Fitur 2 |

---

## 6. Catatan Versi Laravel

Dokumen soal menyebut aplikasi "dibangun menggunakan Laravel 13". Repositori ini
berjalan di **Laravel 12.69.2** karena `composer.json` sejak awal mengunci
`laravel/framework ^12.0`. Tidak ada fitur pada delapan soal yang memerlukan API
Laravel 13, sehingga upgrade tidak dilakukan agar kode dan riwayat commit yang sudah
ada tidak perlu ditulis ulang.

---

## 7. Kesenjangan yang Diketahui

1. Nama, NIM, dan URL repositori perlu diverifikasi sebelum pengumpulan.
2. `npm audit` melaporkan 4 kerentanan pada *tooling* pengembangan
   (`concurrently`, `source-map-js`, `follow-redirects`); tidak menyentuh runtime
   aplikasi dan tidak diperbaiki karena di luar lingkup tugas.
3. Tanggal sesi presentasi tidak tercantum pada dokumen soal, sehingga tidak
   dicantumkan di sini.
