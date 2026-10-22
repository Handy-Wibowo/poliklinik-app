# Bahan Presentasi (15 Menit, Offline)

Soal §C.8: presentasi **offline**, **15 menit**, demonstrasi langsung di browser untuk
**semua fitur** dan penjelasan kode. Hanya **satu percobaan**, tidak ada revisi.
Penilaian: kelengkapan pengumpulan 10 %, penyampaian presentasi 50 %, QnA 40 %.

---

## 1. Persiapan Sebelum Masuk Ruang

Jalankan tiga proses ini **sebelum** presentasi dimulai:

```bash
# Terminal 1
php artisan serve

# Terminal 2
php artisan reverb:start --host=127.0.0.1 --port=8080

# (opsional, kalau ada perubahan tampilan)
npm run build
```

Buka tab browser yang sudah siap (jangan mengetik URL saat presentasi):

| Tab | URL | Login |
| --- | --- | --- |
| 1 | `http://127.0.0.1:8000/pasien/dashboard` | `pasien@gmail.com` / `pasien` |
| 2 | `http://127.0.0.1:8000/dokter/dashboard` | `dokter@gmail.com` / `dokter` |
| 3 | `http://127.0.0.1:8000/admin/dashboard` | `admin@gmail.com` / `admin` |
| 4 | Editor: `app/Events/AntrianDiperbarui.php` | — |

Password akun demo seragam per role, jadi tidak perlu menghafal: **semua akun
dokter memakai `dokter`** (`dokter1@demo.local` … `dokter6@demo.local`) dan
**semua akun pasien memakai `pasien`** (`pasien1@demo.local` …
`pasien20@demo.local`). Kalau perlu akun dengan antrian aktif, pakai
`pasien11@demo.local` / `pasien`.

Siapkan juga berkas gambar kecil (JPG/PNG) untuk diunggah sebagai bukti pembayaran.

---

## 2. Urutan Demo (13 menit) + Penjelasan Kode (2 menit)

### 0:00 – 1:00 · Pembuka
- Perkenalkan diri, sebutkan nama aplikasi dan tiga peran.
- Sebutkan stack: Laravel 12.69.2, PHP 8.4, MySQL/MariaDB, Tailwind v4 + DaisyUI,
  PhpSpreadsheet, Laravel Reverb + Echo.
- Sebutkan bahwa ada **165 tes otomatis** yang lulus.

### 1:00 – 3:00 · Fitur 1: Dashboard Pasien
**Demo (tab 1)**
1. Tunjukkan banner antrian aktif: poli, dokter, hari + jam, **Nomor Anda**,
   **Sedang Dilayani**.
2. Scroll ke tabel jadwal — tunjukkan kolom **No, Poli, Dokter, Hari, Jam Periksa,
   Sedang Dilayani**.

**Yang dijelaskan**
- Nomor dilayani diambil dengan **satu query agregat**:
  `DaftarPoli::selectRaw('id_jadwal, MAX(no_antrian) as nomor')->whereIn('status', […])->groupBy('id_jadwal')`
  — bukan satu query per baris.
- Status `selesai` bukan antrian aktif, jadi banner hilang.

### 3:00 – 5:00 · Fitur 3: Riwayat Pendaftaran Poli
**Demo (tab 1)**
1. Klik **Riwayat Pendaftaran** di sidebar.
2. Tunjukkan urutan terbaru lebih dulu + chip status.
3. Klik **Detail** pada baris **Selesai** → tunjukkan catatan dokter, daftar obat,
   total biaya dengan rincian jasa Rp 150.000 + obat.

**Yang dijelaskan**
- Relasi di-*eager load* supaya jumlah query tetap; ada tes yang membatasi jumlah query.
- Detail milik pasien lain → **404**, bukan 403 (tidak membocorkan keberadaan data).

### 5:00 – 7:30 · Fitur 6 + 2: Bukti Pembayaran & Notifikasi
**Demo (tab 1 → tab 3)**
1. Tab 1: menu **Pembayaran** → tunjukkan tagihan **Belum Bayar** → unggah gambar →
   status berubah **Menunggu Verifikasi**.
2. Tab 3 (admin): menu **Verifikasi Pembayaran** → klik **Lihat Bukti** (tab baru,
   bukti tampil dari disk privat) → klik **Verifikasi**.
3. Tab 1: **klik lonceng → dropdown terbuka di halaman yang sama** (tidak berpindah
   halaman), berisi notifikasi baru **"Pembayaran Terverifikasi"**; badge merah
   menandakan belum dibaca. Klik **Tandai dibaca** → kembali ke dashboard dengan badge
   berkurang. Tunjukkan juga **Lihat semua notifikasi** untuk halaman penuh.
4. Tab 2 (dokter): klik lonceng → dropdown memuat notifikasi **"Bukti Pembayaran Baru"**
   dari pasien yang ia periksa.

**Yang dijelaskan**
- Bukti disimpan di disk **`local`** dan disajikan lewat route ber-otorisasi, jadi
  **tidak** butuh `storage:link`.
- Notifikasi memakai channel `database` dan **tidak di-queue** → `QUEUE_CONNECTION=sync`
  cukup, tidak perlu `queue:work`.
- **Satu event = satu notifikasi**: verifikasi ulang pada tagihan lunas berhenti lebih
  awal, jadi tidak ada notifikasi ganda.
- Lonceng adalah **dropdown**, bukan tautan: data 5 notifikasi terbaru disuntikkan view
  composer di `AppServiceProvider`, panel memakai `<details>` sehingga tetap terbuka
  walau JavaScript mati, dan parameter `kembali` dibatasi ke URL internal aplikasi.

### 7:30 – 9:30 · Fitur 4: Antrian Real-Time
**Demo (tab 1 + tab 2 berdampingan)**
1. Tab 1 tetap di dashboard pasien.
2. Tab 2: dokter memeriksa pasien pada jadwal yang sama.
3. Tab 1: angka **Sedang Dilayani** berubah **tanpa refresh**.

**Yang dijelaskan (buka `app/Events/AntrianDiperbarui.php` di tab 4)**
- `implements ShouldBroadcastNow` → langsung dikirim, tanpa worker.
- `broadcastOn()` mengembalikan `new Channel('antrian')` — **kanal publik**.
- `broadcastWith()` hanya `{id_jadwal, id_poli, nomor}` — **tanpa identitas pasien**.
- `resources/js/antrian.js` hanya menambal angka; bila Reverb mati halaman tetap benar
  (progressive enhancement).
- Pemanggilan event dibungkus `try/catch` + `report()` supaya Reverb mati tidak
  membatalkan data pemeriksaan.

### 9:30 – 11:30 · Fitur 5: Export Excel
**Demo (tab 3, lalu tab 2)**
1. Tab 3: **Data Obat** → klik **Export Excel** → buka berkas → tunjukkan kolom
   **Harga** dan **Stok**.
2. Tab 3: **Data Dokter**, **Data Pasien** → export.
3. Tab 2 (dokter): **Jadwal Periksa** → export (hanya jadwal dokter itu);
   **Riwayat Pasien** → export (hanya pasien yang ia periksa).

**Yang dijelaskan**
- Kolom `stok` belum ada di skema awal → ditambahkan lewat migrasi.
- Export dokter mengambil `id_dokter` dari **sesi**, bukan dari parameter URL.
- Route export dideklarasikan **sebelum** `Route::resource` agar tidak tertelan
  wildcard `admin/dokter/{dokter}`.

### 11:30 – 13:00 · Fitur 7: Ganti Password
**Demo (tab 3)**
1. Klik **Profil** di sidebar.
2. Coba password lama yang salah → tunjukkan pesan error **di bawah field**.
3. Coba password baru < 8 karakter → error.
4. Coba konfirmasi tidak sama → error.
5. Isi benar → simpan → pesan sukses "Password berhasil diubah."
6. (Opsional) logout, login dengan password baru.

**Yang dijelaskan**
- Validasi ada di `UpdatePasswordRequest` (Form Request), aturannya
  `current_password`, `min:8`, `confirmed`, `different:current_password`.
- Password di-hash lewat cast `'password' => 'hashed'` pada model `User`.

### 13:00 – 14:00 · Penutup Teknis
- Sebutkan **165 tes / 548 assertion** lulus (`php artisan test`).
- Sebutkan **26 commit lokal** di atas `origin/main`, satu commit per fitur, belum
  di-push.
- Sebutkan batasan versi: soal menyebut Laravel 13, proyek berjalan di Laravel 12.69.2
  karena `composer.json` mengunci `^12.0`, dan tidak ada fitur yang memerlukannya.

### 14:00 – 15:00 · Sisa waktu
Sisakan untuk satu pertanyaan singkat atau jeda sebelum QnA.

---

## 3. Bagian Kode yang Ditunjukkan

| Berkas | Satu hal yang ditunjukkan |
| --- | --- |
| `app/Http/Controllers/Pasien/DashboardController.php` | Query agregat `MAX(no_antrian)` per `id_jadwal` |
| `app/Models/JadwalPeriksa.php` | `nomorDilayani()` — definisi "sedang dilayani" |
| `app/Http/Controllers/Pasien/PoliController.php` | Cek satu-pendaftaran-aktif + `lockForUpdate()` |
| `app/Events/AntrianDiperbarui.php` | `ShouldBroadcastNow`, kanal publik, payload tanpa identitas |
| `resources/js/antrian.js` | Progressive enhancement, keluar bila `!window.Echo` |
| `app/Http/Controllers/Admin/PembayaranController.php` | Streaming bukti + guard verifikasi ganda |
| `app/Http/Requests/UpdatePasswordRequest.php` | Aturan validasi password |
| `app/Exports/SpreadsheetExport.php` | Kelas dasar export, `streamDownload` |

---

## 4. Bank Pertanyaan QnA (40 %) beserta Jawaban

### Arsitektur & Laravel

**T: Kenapa memakai Laravel 12, padahal soal menyebut Laravel 13?**
J: `composer.json` sejak awal mengunci `laravel/framework ^12.0`, dan proyek berjalan di
12.69.2. Tidak ada satu pun fitur yang diminta memerlukan API Laravel 13, jadi upgrade
tidak memberi manfaat tetapi berisiko merusak kode yang sudah ada dan riwayat commit.
Keputusan ini dicatat di README bagian 8.

**T: Apa fungsi middleware `role`?**
J: `App\Http\Middleware\RoleMiddleware` membandingkan `Auth::user()->role` dengan
parameter yang diberikan route (`role:admin`, `role:dokter`, `role:pasien`). Bila tidak
cocok, permintaan ditolak 403. Middleware ini didaftarkan dengan alias `role` di
`bootstrap/app.php`.

**T: Kenapa ada route yang dideklarasikan sebelum `Route::resource`?**
J: `Route::resource('dokter', …)` membuat wildcard `admin/dokter/{dokter}`. Bila
`admin/export/dokter` dideklarasikan setelahnya, Laravel bisa mencocokkannya sebagai
`{dokter}` = `"export"`. Karena itu route export diletakkan lebih dulu.

### Database & Model

**T: Kenapa `stok` ditambahkan lewat migrasi, bukan langsung di migration awal?**
J: Skema awal tidak punya kolom `stok`, sedangkan soal mewajibkan kolom stok di export
obat. Migrasi baru bersifat aditif (`default(0)`) sehingga data lama tetap aman dan
riwayat migrasi tetap jujur.

**T: Bagaimana dokter menuliskan jumlah obat yang diresepkan?**
J: Setiap baris obat di form Periksa punya input **Jumlah** (minimal 1). Nilainya
disimpan di `detail_periksa.jumlah` (migrasi `add_jumlah_to_detail_periksa_table`,
default 1 agar baris lama tetap bermakna). Subtotal baris = `harga x jumlah` lewat
`DetailPeriksa::subtotal()`, dan itu yang tampil di riwayat dokter, riwayat pasien,
serta rincian tagihan.

**T: Kalau klien mengubah angka biaya lewat devtools, tagihan bisa dipalsukan?**
J: Tidak. Form tidak lagi mengirim `biaya_periksa`; server yang menghitung
`subtotal obat + Rp 150.000` dari harga di database. Ada tes
`test_forged_biaya_periksa_from_client_is_ignored` yang mengirim `biaya_periksa = 1`
dan memastikan tagihan tetap Rp 155.000. Payload `obat_json` juga divalidasi: id obat
harus ada di tabel `obat`, jumlah minimal 1, dan id ganda digabung jumlahnya.

**T: Bagaimana nomor antrian dijamin tidak kembar?**
J: Di `PoliController@submit`, nomor dihitung di dalam `DB::transaction` dengan
`lockForUpdate()` lalu `MAX(no_antrian) + 1`. `MAX+1` mencegah **duplikat**; cara lama
`count()+1` bisa menghasilkan nomor kembar ketika ada baris yang dihapus. Ada tes yang
membuktikan hal ini, dan mutasi `max()` → `count()` membuat tes gagal.

**T: Apa arti "nomor sedang dilayani"?**
J: `MAX(no_antrian)` di antara baris berstatus `diperiksa` atau `selesai` pada jadwal
tersebut. Karena memakai MAX, nilainya **tidak pernah mundur** ketika status berubah
dari `diperiksa` ke `selesai`.

**T: Kenapa `periksa` tidak punya kolom status sendiri?**
J: Status antrian disimpan di `daftar_poli.status` (menunggu/diperiksa/selesai), karena
status itu milik pendaftaran, bukan milik hasil pemeriksaan. Status pembayaran
(`belum/menunggu/lunas`) disimpan terpisah di `periksa` karena itu milik tagihan.

### Keamanan

**T: Bagaimana mencegah dokter memeriksa pasien dokter lain?**
J: `PeriksaPasienController` punya helper privat `daftarPoliMilikDokter($id)` yang
memakai `whereHas('jadwalPeriksa', fn ($q) => $q->where('id_dokter', Auth::id()))`
lalu `firstOrFail()`. Dipakai di `create()` **dan** `store()`, jadi POST lintas dokter
menghasilkan 404 dan tidak ada baris `periksa` yang dibuat. `id_daftar_poli` juga
divalidasi `required|integer`.

**T: Bagaimana bukti pembayaran diamankan?**
J: Disimpan di disk `local` (`storage/app/private`), bukan `public`. Tidak ada
`storage:link`, jadi tidak ada URL statis. Akses hanya lewat
`admin.pembayaran.bukti` yang memakai `Storage::disk('local')->response($path)` dan
dilindungi middleware `role:admin`.

**T: Kenapa pasien lain mendapat 404, bukan 403, saat membuka detail riwayat?**
J: 403 berarti "ada, tapi kamu tidak berhak" — itu membocorkan keberadaan data. 404
membuat penyerang tidak bisa membedakan "tidak ada" dari "bukan milikmu".

**T: Bagaimana mencegah pengguna menandai notifikasi orang lain?**
J: Semua akses lewat `$request->user()->notifications()`, lalu `whereKey($id)->firstOrFail()`.
Notifikasi milik orang lain tidak masuk hasil query sehingga menghasilkan 404.

**T: Kenapa lonceng dibuat dropdown, bukan halaman sendiri?**
J: Supaya pengguna tidak kehilangan konteks. Kalau lonceng berupa tautan, membuka
notifikasi berarti meninggalkan dashboard dan apa pun yang sedang terjadi di sana
(misalnya angka antrian yang berubah). Dropdown menampilkan 5 notifikasi terbaru di
atas halaman yang sedang dibuka, dan halaman penuh tetap tersedia lewat tautan
**Lihat semua notifikasi** — jadi tidak ada fungsi yang hilang.

**T: Bagaimana data dropdown dikirim ke header tanpa mengubah semua controller?**
J: View composer di `AppServiceProvider::boot()` untuk view
`components.partials.header`: menghitung `unreadNotifications()->count()` dan mengambil
`notifications()->orderByDesc('created_at')->take(5)->get()`. Controller tidak perlu
tahu apa-apa, dan query-nya hanya jalan pada header yang memang dirender.

**T: Kalau JavaScript mati, apakah dropdown masih bisa dipakai?**
J: Bisa. Panel memakai elemen `<details>`/`<summary>` yang dibuka-tutup oleh browser
sendiri. Skrip hanya menambahkan dua kenyamanan: tutup saat klik di luar dan tutup saat
tombol Escape ditekan.

**T: Setelah "Tandai dibaca" dari dropdown, pengguna dilempar ke mana?**
J: Kembali ke halaman yang tadi dibuka. Form mengirim hidden input `kembali` berisi
`url()->current()`, dan `NotificationController` hanya menerimanya bila nilainya diawali
`url('/')` — URL luar diabaikan supaya tidak jadi open redirect. Ada tes
`test_kembali_parameter_cannot_redirect_outside_the_application`, dan saya buktikan
dengan mutasi: mengganti whitelist itu dengan `true` membuat tes gagal.

### Notifikasi & Real-time

**T: Kenapa notifikasi tidak di-queue?**
J: Channel-nya hanya `database` dan tidak mengimplementasikan `ShouldQueue`, sehingga
penulisan terjadi langsung di request. Dengan `QUEUE_CONNECTION=sync` tidak perlu
menjalankan `queue:work` saat demo. Kalau nanti ditambah channel email, barulah queue
berguna.

**T: Bagaimana dijamin satu event hanya menghasilkan satu notifikasi?**
J: `verifikasi()` berhenti lebih awal bila `status_pembayaran` sudah `lunas`. Ada tes
`test_verifying_twice_does_not_duplicate_the_notification`; saya buktikan dengan
mutasi: mengganti guard itu dengan `if (false)` membuat tes gagal.

**T: Apa bedanya `ShouldBroadcast` dan `ShouldBroadcastNow`?**
J: `ShouldBroadcast` menaruh event di queue, jadi butuh worker. `ShouldBroadcastNow`
langsung mengirim saat itu juga — cocok untuk demo tanpa worker dan untuk data yang
harus segera tampil.

**T: Bagaimana kalau Reverb mati saat presentasi?**
J: Nomor dilayani sudah dirender server-side, jadi halaman tetap benar. JavaScript
keluar lebih awal bila `window.Echo` tidak ada. Selain itu pemanggilan event dibungkus
`try/catch` + `report()`, sehingga data pemeriksaan tetap tersimpan walaupun broadcast
gagal — ada tes yang membuktikan ini.

**T: Apakah data pasien ikut terkirim lewat WebSocket?**
J: Tidak. Payload hanya `{id_jadwal, id_poli, nomor}`. Ada tes yang memastikan tidak
ada `nama`, `no_rm`, `email`, `id_pasien`.

### Export

**T: Kenapa memakai PhpSpreadsheet langsung, bukan maatwebsite/excel?**
J: `maatwebsite/excel` 4.x memerlukan PHP `^8.3` dan `openspout` 5.x memerlukan PHP
8.4–8.6, sedangkan `phpoffice/phpspreadsheet` 5.10 cukup PHP `^8.2`. Memakai
PhpSpreadsheet langsung menghindari ketergantungan wrapper dan tetap menghasilkan
`.xlsx` asli.

**T: Bagaimana membuktikan berkas Excel-nya benar-benar valid?**
J: Tes menuliskan hasil stream ke berkas sementara, lalu membukanya kembali dengan
`IOFactory::load()` dan memeriksa isi sel. Jadi bukan hanya header yang diuji.

**T: Apakah export dokter bisa dipakai melihat data dokter lain?**
J: Tidak. Controller mengambil `$request->user()->id`; parameter `?id_dokter=` diabaikan.
Ada tes khusus yang mengirim `?id_dokter=` milik dokter lain dan memastikan hasilnya
tetap hanya milik dokter yang login.

### Pengujian

**T: Berapa tes dan apa saja yang dicakup?**
J: 165 tes / 548 assertion, 23 berkas di `tests/Feature`. Setiap fitur punya berkas
sendiri. Uji berjalan di SQLite `:memory:` sehingga tidak menyentuh database
development.

**T: Apa itu mutation test yang Anda sebut?**
J: Saya sengaja merusak kode (mis. mengganti `MAX` dengan `COUNT`, menghapus filter
`id_dokter`, melepas guard notifikasi) lalu memastikan tes **gagal**. Kalau tes tetap
lulus, berarti tes itu tidak benar-benar menjaga apa pun.

**T: Bagaimana memastikan tidak ada N+1 query?**
J: Saya ukur dulu dengan `DB::listen` pada data nyata (mis. 12 jadwal → 5 query), lalu
menetapkan batas di tes (12). Setelah itu saya hapus eager loading-nya dan memastikan
tes gagal — jadi batas itu memang menangkap N+1.

### Lain-lain

**T: Kenapa `storage:link` tidak dijalankan?**
J: Karena bukti pembayaran bersifat sensitif. Disk `local` + route ber-otorisasi lebih
aman daripada symlink publik. Laravel sudah menyediakan route `storage.local`, tetapi
saya tidak memakainya untuk bukti.

**T: Apa yang terjadi kalau admin memverifikasi tagihan tanpa bukti?**
J: Ditolak dengan 422 (`abort_if(blank($periksa->bukti_pembayaran), 422)`) dan status
tetap `belum`. Tombolnya juga `disabled` di tampilan.

**T: Bagaimana alur status dari daftar sampai selesai?**
J: `daftar_poli.status`: `menunggu` (baru daftar) → `diperiksa` (dokter menyimpan
pemeriksaan) → `selesai` (admin memverifikasi pembayaran). `periksa.status_pembayaran`:
`belum` → `menunggu` (bukti diunggah) → `lunas` (admin verifikasi).

**T: Kalau diminta menambah fitur baru, di mana Anda mulai?**
J: Migrasi (aditif) → model + konstanta status → controller dengan validasi Form
Request → view memakai komponen layout yang ada → tes fitur → satu commit lokal dengan
pesan `feat(scope): ...`. Pola ini yang saya pakai untuk 26 commit sebelumnya.

---

## 5. Hal yang Sebaiknya Tidak Diklaim

- Jangan mengatakan "sudah di-push ke GitHub" — seluruh pekerjaan hanya **commit
  lokal**.
- Jangan menyebut tanggal presentasi; tanggal tidak ada di dokumen soal.
- Jangan mengklaim aplikasi berjalan di Laravel 13.
- Jangan mengklaim ada notifikasi real-time — real-time hanya untuk antrian.
