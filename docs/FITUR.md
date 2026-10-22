# Dokumentasi Fitur

Delapan fitur sesuai `SOAL_FT_WD_GANJIL_2026_2027.pdf`. Untuk setiap fitur dijelaskan
**apa yang dibangun**, **cara memakainya**, dan **batasan teknis** yang diterapkan.

---

## Fitur 1 — Dashboard Pasien

### Penjelasan
Dashboard pasien menampilkan dua hal sekaligus: banner antrian aktif milik pasien yang
sedang login, dan tabel seluruh jadwal poliklinik beserta nomor antrian yang sedang
dilayani pada masing-masing jadwal.

### Cara pakai
1. Login sebagai `pasien@gmail.com` / `pasien`.
2. Halaman `pasien.dashboard` langsung terbuka.
3. Jika pasien punya pendaftaran berstatus `menunggu` atau `diperiksa`, banner
   menampilkan **poli**, **dokter**, **hari + jam periksa**, **nomor antrian pasien**,
   dan **nomor yang sedang dilayani**.
4. Jika tidak ada pendaftaran aktif, banner diganti pesan "Anda belum terdaftar pada
   antrian mana pun." beserta tombol menuju pendaftaran.
5. Tabel di bawahnya menampilkan kolom **No, Poli, Dokter, Hari, Jam Periksa, Sedang
   Dilayani** untuk seluruh jadwal.

### Batasan teknis
- Banner hanya muncul untuk status `menunggu` / `diperiksa`; pendaftaran `selesai`
  dianggap tidak aktif.
- Nomor dilayani dihitung sebagai `MAX(no_antrian)` pada baris berstatus `diperiksa`
  atau `selesai` untuk jadwal tersebut; bila belum ada yang dilayani, ditampilkan `–`.
- Seluruh nomor dilayani diambil dengan **satu query agregat** `GROUP BY id_jadwal`,
  bukan satu query per baris. Batas query diuji (`PasienDashboardTest`, batas 12 untuk
  12 jadwal).
- Kolom status dan nomor memakai atribut `data-jadwal-id` agar dapat diperbarui oleh
  JavaScript tanpa merender ulang halaman.
- Halaman dilindungi middleware `role:pasien`; dokter dan admin mendapat 403.

### Berkas utama
`app/Http/Controllers/Pasien/DashboardController.php`,
`resources/views/pasien/dashboard.blade.php`,
`tests/Feature/PasienDashboardTest.php`

---

## Fitur 2 — Notifikasi

### Penjelasan
Notifikasi memakai kelas `Notification` bawaan Laravel dengan channel `database`
(tabel `notifications`). Ada dua jenis notifikasi:

| Jenis | Penerima | Pemicu |
| --- | --- | --- |
| `pembayaran_lunas` | Pasien | Admin menekan **Verifikasi** pada tagihan |
| `bukti_pembayaran_diunggah` | Dokter pemeriksa | Pasien mengunggah bukti pembayaran |

### Cara pakai
1. Ikon **lonceng** di navbar menampilkan jumlah notifikasi belum dibaca (badge merah,
   `99+` bila lebih dari 99).
2. **Klik lonceng membuka dropdown** berisi maksimal 5 notifikasi terbaru, tanpa
   meninggalkan halaman yang sedang dibuka. Notifikasi belum dibaca diberi latar biru
   muda + chip **Baru**.
3. Di dalam dropdown ada tombol **Tandai dibaca** per notifikasi dan **Tandai semua
   dibaca** untuk seluruh badge. Keduanya mengembalikan pengguna ke halaman yang tadi
   sedang dibuka (`kembali`), bukan melempar ke halaman lain.
4. Tautan **Lihat semua notifikasi** di dasar dropdown membuka halaman penuh
   `notifikasi.index` (daftar terbaru lebih dulu, paginasi 15 per halaman).
5. Pada halaman penuh, tombol **Tandai Dibaca** pada satu kartu menandai notifikasi itu
   dan mengarahkan ke halaman terkait (halaman pembayaran untuk pasien, riwayat pasien
   untuk dokter).
6. Bila tidak ada notifikasi, dropdown menampilkan pesan "Belum ada notifikasi."

### Batasan teknis
- **Satu event = satu notifikasi.** Verifikasi ulang pada tagihan yang sudah `lunas`
  berhenti lebih awal (`if ($periksa->status_pembayaran === Periksa::STATUS_LUNAS) return …`),
  sehingga tidak ada notifikasi ganda. Diuji lewat `NotifikasiTest`
  (`test_verifying_twice_does_not_duplicate_the_notification`) dan dibuktikan dengan
  mutasi: mengganti guard itu dengan `if (false)` membuat uji gagal.
- Notifikasi **tidak di-queue** (`via()` hanya `['database']`, tanpa
  `ShouldQueue`), jadi `QUEUE_CONNECTION=sync` cukup dan `queue:work` tidak perlu
  dijalankan saat demo.
- Semua akses lewat `$request->user()->notifications()`, sehingga pengguna hanya dapat
  melihat dan menandai notifikasinya sendiri. Menandai notifikasi milik orang lain
  menghasilkan **404**, bukan 403 — agar keberadaan notifikasi orang lain tidak bocor.
- Tampilan berbasis page-load; tidak ada pembaruan real-time untuk notifikasi (sesuai
  soal, real-time hanya diwajibkan untuk antrian).
- Dropdown memakai elemen `<details>`/`<summary>`, jadi panel tetap bisa dibuka walau
  JavaScript mati; skrip hanya menambahkan tutup-saat-klik-luar dan tutup-saat-Escape.
- Data dropdown disuntikkan lewat **view composer** di `AppServiceProvider` (maksimal 5
  baris + jumlah belum dibaca), sehingga tidak ada controller yang perlu mengirim
  variabel tambahan. Batas 5 diuji dengan mutasi: `->take(5)` → `->take(50)` membuat uji
  gagal.
- Parameter `kembali` hanya diterima bila berupa URL internal aplikasi ini
  (`str_starts_with($kembali, url('/'))`); selain itu diabaikan. Diuji lewat
  `test_kembali_parameter_cannot_redirect_outside_the_application` dan dibuktikan
  dengan mutasi (whitelist diganti `true` → uji gagal).

### Berkas utama
`app/Notifications/PembayaranLunas.php`,
`app/Notifications/BuktiPembayaranDiunggah.php`,
`app/Http/Controllers/NotificationController.php`,
`app/Providers/AppServiceProvider.php` (view composer dropdown),
`resources/views/notifikasi/index.blade.php`,
`resources/views/components/partials/header.blade.php` (lonceng + dropdown),
`tests/Feature/NotifikasiTest.php`,
`tests/Feature/NotifikasiDropdownTest.php`

---

## Fitur 3 — Riwayat Pendaftaran Poli

### Penjelasan
Halaman berisi seluruh pendaftaran poli milik pasien yang sedang login, terbaru lebih
dulu, lengkap dengan tombol **Detail** untuk pendaftaran yang sudah diperiksa.

### Cara pakai
1. Login sebagai pasien → menu sidebar **Riwayat Pendaftaran**.
2. Tabel menampilkan **No, Poli, Dokter, Tanggal Jadwal, No. Antrian, Status**.
3. Status ditampilkan sebagai chip: **Menunggu** (kuning), **Sedang Diperiksa** (biru),
   **Selesai** (hijau).
4. Bila sudah diperiksa, muncul tombol **Detail**; bila belum, tertulis
   "Belum diperiksa".
5. Halaman detail menampilkan **Informasi Pendaftaran**, **Catatan Dokter**,
   **Obat yang Diresepkan** (nama, kemasan, jumlah, harga, subtotal), dan
   **Total Biaya Periksa** beserta rincian biaya jasa Rp 150.000 + harga obat.

### Batasan teknis
- Relasi di-eager-load (`jadwalPeriksa.dokter.poli`, `periksas`), sehingga jumlah query
  tetap konstan. Diuji dengan batas 15 query untuk 10 baris.
- Detail pendaftaran milik pasien lain menghasilkan **404** (bukan 403), agar
  keberadaan data pasien lain tidak dapat ditebak.
- Daftar dipaginasi 15 baris per halaman.
- Tabel riwayat sengaja **hanya** menampilkan kolom yang diminta soal; `keluhan`
  tidak ditampilkan di daftar (hanya di halaman detail).
- Jumlah obat disimpan pada `detail_periksa.jumlah` (default 1), dan subtotal baris
  dihitung `harga x jumlah` lewat `DetailPeriksa::subtotal()`.

### Berkas utama
`app/Http/Controllers/Pasien/RiwayatPendaftaranController.php`,
`resources/views/pasien/riwayat-pendaftaran/index.blade.php`,
`resources/views/pasien/riwayat-pendaftaran/show.blade.php`,
`tests/Feature/RiwayatPendaftaranTest.php`

---

## Fitur 4 — Sistem Antrian Real-Time

### Penjelasan
Nomor antrian yang sedang dilayani pada dashboard pasien diperbarui tanpa reload
halaman, memakai **Laravel Reverb** sebagai WebSocket server dan **Laravel Echo** di
frontend.

### Cara pakai
1. Jalankan `php artisan reverb:start --host=127.0.0.1 --port=8080`.
2. Buka dashboard pasien di satu jendela.
3. Di jendela lain, login sebagai dokter dan periksa seorang pasien (atau sebagai admin
   verifikasi pembayaran).
4. Angka pada kolom **Sedang Dilayani** untuk jadwal terkait berubah seketika, tanpa
   me-refresh halaman.

### Batasan teknis
- Event `App\Events\AntrianDiperbarui` mengimplementasikan `ShouldBroadcastNow`
  sehingga langsung dikirim tanpa worker queue.
- Kanal bersifat **publik** (`Channel('antrian')`) dan hanya membawa
  `{id_jadwal, id_poli, nomor}` — tidak ada identitas pasien. Diuji dengan
  `assertArrayNotHasKey` untuk `nama`, `no_rm`, `email`, `id_pasien`.
- **Progressive enhancement**: nomor dilayani sudah dirender server-side. Tanpa Reverb
  halaman tetap benar; JavaScript hanya menambal angka yang berubah
  (`resources/js/antrian.js` keluar lebih awal bila `window.Echo` tidak ada).
- Kegagalan broadcast tidak membatalkan data klinis: pemanggilan event dibungkus
  `try { … } catch (\Throwable $e) { report($e); }`.
- Dibuktikan berjalan di Windows: `reverb:start` mencatat
  `INFO Starting server on 127.0.0.1:8080`, port 8080 listen, koneksi WebSocket
  berhasil upgrade (HTTP 101), dan setelah `AntrianDiperbarui::dispatch(4242, 7, 33)`
  klien menerima frame `{"event":"antrian.diperbarui","data":"{\"id_jadwal\":4242,\"id_poli\":7,\"nomor\":33}","channel":"antrian"}`.

### Berkas utama
`app/Events/AntrianDiperbarui.php`, `resources/js/echo.js`,
`resources/js/antrian.js`, `config/reverb.php`, `config/broadcasting.php`,
`routes/channels.php`, `tests/Feature/AntrianBroadcastTest.php`

---

## Fitur 5 — Export Excel

### Penjelasan
Tombol **Export Excel** menghasilkan berkas `.xlsx` asli (bukan CSV) memakai
`phpoffice/phpspreadsheet`.

| Halaman | Isi kolom | Cakupan |
| --- | --- | --- |
| Data Dokter (Admin) | No, Nama Dokter, Email, No. KTP, No. HP, Alamat, Poli | Semua dokter |
| Data Pasien (Admin) | No, No. Rekam Medis, Nama Pasien, Email, No. KTP, No. HP, Alamat | Semua pasien |
| Data Obat (Admin) | No, Nama Obat, Kemasan, **Harga (Rp)**, **Stok** | Semua obat |
| Jadwal Periksa (Dokter) | No, Hari, Jam Mulai, Jam Selesai, Status | Hanya jadwal dokter yang login |
| Riwayat Pasien (Dokter) | No, Tanggal Periksa, No. Rekam Medis, Nama Pasien, Poli, Keluhan, Catatan Dokter, Total Biaya (Rp) | Hanya pasien yang diperiksa dokter tersebut |

### Cara pakai
Buka halaman terkait (mis. **Data Obat**) → klik tombol hijau **Export Excel** di
kanan atas. Berkas terunduh dengan nama `Data-Obat-YYYYMMDD-HHMMSS.xlsx`.

### Batasan teknis
- Stok dan harga **wajib** ada di export obat — karena itu ditambahkan migrasi
  `add_stok_to_obat_table` (kolom `stok` sebelumnya tidak ada di skema).
- Baris judul diberi gaya (teks putih di atas `#2D4499`, tinggi 22, border tipis),
  kolom auto-width, dan panel judul dibekukan (`freezePane('A2')`).
- Berkas dikirim sebagai **streamed download**, bukan disimpan di disk.
- Export dokter mengambil `id_dokter` dari sesi (`$request->user()->id`). Parameter
  `?id_dokter=` diabaikan — diuji secara eksplisit pada `DokterExportTest`.
- Route export dideklarasikan **sebelum** `Route::resource`, agar tidak tertelan
  wildcard `admin/dokter/{dokter}`.
- Setiap export memerlukan peran yang tepat; pasien mendapat 403, tamu diarahkan ke
  login.
- Uji membaca kembali berkas hasil stream dengan `IOFactory::load()` dan memeriksa isi
  sel, bukan hanya header — jadi terbukti berkasnya benar-benar dapat dibuka Excel.

### Berkas utama
`app/Exports/SpreadsheetExport.php` (kelas dasar),
`app/Exports/{Dokter,Pasien,Obat,JadwalPeriksa,RiwayatPasien}Export.php`,
`app/Http/Controllers/Admin/ExportController.php`,
`app/Http/Controllers/Dokter/ExportController.php`,
`resources/views/components/tombol-export.blade.php`,
`tests/Feature/AdminExportTest.php`, `tests/Feature/DokterExportTest.php`

---

## Fitur 6 — Upload Bukti Pembayaran

### Penjelasan
Pasien melihat tagihan hasil pemeriksaan dan mengunggah foto bukti pembayaran. Admin
melihat daftar tagihan yang menunggu verifikasi, membuka bukti, lalu menandainya lunas.

### Cara pakai
**Pasien**
1. Login → menu sidebar **Pembayaran**.
2. Setiap kartu tagihan menampilkan tanggal, poli, dokter, rincian obat (nama, jumlah,
   subtotal), total biaya, dan status (**Belum Bayar** / **Menunggu Verifikasi** /
   **Lunas**).
3. Pilih berkas gambar (JPG/PNG, maks 2 MB) → **Kirim Bukti**. Status berubah menjadi
   **Menunggu Verifikasi**.

**Admin**
1. Login → menu sidebar **Verifikasi Pembayaran**.
2. Filter `menunggu` / `lunas` / `belum` / `semua`.
3. Klik **Lihat Bukti** (terbuka di tab baru) untuk memeriksa foto.
4. Klik **Verifikasi** → status menjadi **Lunas**, waktu verifikasi dan admin pencatat
   tersimpan, dan pasien menerima notifikasi.

### Batasan teknis
- Bukti disimpan di disk **`local`** pada `storage/app/private/bukti-pembayaran`,
  **bukan** disk `public`. `storage:link` tidak dijalankan, sehingga berkas tidak dapat
  diakses langsung lewat URL publik.
- Berkas disajikan lewat route ber-otorisasi `admin.pembayaran.bukti` yang memakai
  `Storage::disk('local')->response($path)` dan hanya untuk admin.
- Validasi unggahan: `required|image|mimes:jpg,jpeg,png|max:2048`.
- Pasien hanya dapat mengunggah bukti untuk tagihannya sendiri
  (`abort_unless($periksa->daftarPoli?->id_pasien === $request->user()->id, 403)`).
- Bukti tidak dapat diganti setelah tagihan `lunas`.
- Verifikasi tanpa bukti ditolak (`abort_if(blank($periksa->bukti_pembayaran), 422)`).
- Verifikasi juga memindahkan `daftar_poli.status` menjadi `selesai`, sehingga pasien
  boleh mendaftar poli lagi.
- Folder bukti masuk `.gitignore` agar bukti pembayaran nyata tidak pernah ter-commit.

### Berkas utama
`app/Http/Controllers/Pasien/PembayaranController.php`,
`app/Http/Controllers/Admin/PembayaranController.php`,
`resources/views/pasien/pembayaran/index.blade.php`,
`resources/views/admin/pembayaran/index.blade.php`,
`tests/Feature/PembayaranTest.php`

---

## Fitur 7 — Ganti Password

### Penjelasan
Halaman **Profil** dapat diakses oleh **semua peran** (admin, dokter, pasien) dan berisi
formulir ganti password.

### Cara pakai
1. Klik **Profil** di sidebar (tersedia untuk semua peran).
2. Isi **Password Lama**, **Password Baru**, **Konfirmasi Password Baru**.
3. Klik **Simpan** → muncul pesan sukses "Password berhasil diubah."
4. Bila validasi gagal, pesan kesalahan muncul **di bawah field yang bersangkutan**.

### Batasan teknis
- Validasi di `App\Http\Requests\UpdatePasswordRequest` (Form Request), bukan di
  controller.
- Aturan: `current_password` → `required|current_password`; `password` →
  `required|string|min:8|confirmed|different:current_password`.
- Password disimpan sebagai hash melalui cast `'password' => 'hashed'` pada model
  `User`.
- Pengguna hanya dapat mengubah password miliknya sendiri: controller selalu memakai
  `$request->user()`, tidak pernah menerima id pengguna dari request.
- Pesan kesalahan dan label ditulis dalam bahasa Indonesia.

### Berkas utama
`app/Http/Requests/UpdatePasswordRequest.php`,
`app/Http/Controllers/ProfileController.php`,
`resources/views/profile/edit.blade.php`,
`tests/Feature/ProfilePasswordTest.php`

---

## Fitur 8 — Presentasi

Lihat [PRESENTASI.md](PRESENTASI.md) untuk urutan demo 15 menit, bagian kode yang
ditunjukkan, dan bank pertanyaan QnA beserta jawabannya.
