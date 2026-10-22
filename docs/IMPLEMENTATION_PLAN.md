# Implementation Plan — Fast Track Web Developer

Poliklinik App · branch `fast-track-assignment`

Dokumen ini adalah rencana kerja untuk menyelesaikan 8 fitur yang dinilai pada
soal Fast Track Web Developer. Rencana disusun setelah membaca
`SOAL_FT_WD_GANJIL_2026_2027.pdf` dan memeriksa kondisi repository apa adanya
(bukan asumsi).

Status dokumen: **rencana yang sudah diperbarui** setelah fondasi (dependensi,
skema, seeder) selesai dikerjakan. Bagian bertanda **[SELESAI]** sudah
dikerjakan dan di-commit; sisanya masih rencana.

---

## 1. Kondisi awal repository

Diperiksa langsung, bukan diasumsikan:

| Aspek | Kondisi awal |
|---|---|
| Framework | Laravel **12.69.2** (PDF menyebut Laravel 13) |
| PHP | 8.2.12 → sudah dinaikkan ke **8.4.27** |
| Route | 52 route (53 setelah `install:broadcasting` menambah `broadcasting/auth`) |
| Test | 13 test, 63 assertion, semua lulus |
| Tabel | 10 migrasi (users, poli, jadwal_periksa, daftar_poli, periksa, obat, detail_periksa, cache, jobs, sessions) |
| Data | 5 user, 4 poli, 1 obat, 2 jadwal, 1 daftar_poli, 0 periksa |

Kesenjangan yang ditemukan saat audit:

1. `obat` tidak punya kolom `stok` — syarat Export Excel tidak terpenuhi.
2. Tidak ada konsep pembayaran sama sekali (tidak ada status, tidak ada bukti).
3. Tidak ada tabel `notifications` dan tidak ada Notification class.
4. Tidak ada `config/broadcasting.php`, Reverb, maupun Echo.
5. Tidak ada library Excel.
6. Dashboard pasien dan dashboard dokter masih stub satu baris.
7. Tidak ada konsep "nomor sedang dilayani" di skema.
8. Aturan "pasien tidak boleh mendaftar dua poli sekaligus" belum ditegakkan;
   penomoran antrian memakai `count()` sehingga rawan duplikat.
9. `id_daftar_poli` tidak divalidasi pada `PeriksaPasienController@store()`
   (sudah dibuktikan bisa menulis lintas dokter lewat probe test).
10. `create()`, `edit()`, `update()`, `destroy()` jadwal periksa tidak dibatasi
    ke dokter pemilik.
11. `header.blade.php` membaca kolom `name` yang tidak ada (tabel memakai `nama`),
    sehingga nama user tampil "Pengguna".
12. Layout hanya menampilkan flash `success`/`error`, sedangkan beberapa
    controller mengirim `message`/`type`.
13. README masih README bawaan Laravel; belum ada dokumentasi fitur, materi
    presentasi, maupun dokumen pengumpulan.

---

## 2. Keputusan teknis

| # | Keputusan | Alasan |
|---|---|---|
| D1 | Tetap di **Laravel 12.69.2**, tidak upgrade ke 13 | PDF menyebut Laravel 13, tetapi proyek berjalan di 12.69.2 dan seluruh fitur yang dinilai tidak membutuhkan API Laravel 13. Upgrade major hanya menambah risiko tanpa nilai tambah untuk penilaian. Perbedaan ini didokumentasikan, bukan disembunyikan. |
| D2 | PHP dinaikkan ke **8.4.27** | Atas permintaan; juga membuka opsi library yang mensyaratkan PHP lebih baru. **[SELESAI]** |
| D3 | Export memakai **`phpoffice/phpspreadsheet` langsung**, bukan maatwebsite/excel atau OpenSpout | `maatwebsite/excel` 4.x mensyaratkan PHP ≥8.3 dan `openspout` 5.x mensyaratkan ≥8.4; keduanya pembungkus tipis. PhpSpreadsheet langsung memberi kendali penuh atas kolom dan format tanpa lapisan tambahan. |
| D4 | Real-time memakai **Laravel Reverb + Laravel Echo + pusher-js** | Disebut eksplisit oleh soal. **[SELESAI dipasang]** |
| D5 | Status antrian disimpan di **`daftar_poli.status`** (`menunggu`/`diperiksa`/`selesai`) | Nomor antrian sudah per-jadwal, jadi status per pendaftaran adalah tempat yang benar. Nomor yang sedang dilayani = `MAX(no_antrian)` pada status `diperiksa`/`selesai`, sehingga nilainya monoton dan tidak pernah mundur. |
| D6 | Status pembayaran disimpan di **`periksa`** | Tagihan lahir dari hasil pemeriksaan, jadi statusnya menempel pada baris `periksa`, bukan pada pendaftaran. |
| D7 | Notifikasi memakai kanal **database, tidak di-queue** | `QUEUE_CONNECTION=database` pada proyek ini berarti notifikasi ter-queue butuh worker; menampilkannya saat page-load sudah cukup menurut soal, jadi menghindari ketergantungan worker. |
| D8 | Broadcast pada channel publik `antrian`, payload `{id_jadwal, id_poli, nomor}` | Hanya berisi nomor antrian, tanpa identitas pasien. |
| D9 | **Progressive enhancement**: halaman tetap benar tanpa WebSocket | Jika Reverb mati, dashboard tetap menampilkan nomor terakhir dari server; Echo hanya memperbarui sel angka. Fitur tidak bergantung pada satu proses tambahan. |
| D10 | Perubahan WIP pengguna **dipertahankan apa adanya** | Ada perubahan belum ter-commit pada `ObatController`, `JadwalPeriksaController`, dan dua view obat. Perubahan itu bukan milik saya; regresi keamanan yang ditimbulkannya dilaporkan sebagai temuan, bukan dibalikkan diam-diam. |
| D11 | Folder `clear/` **tidak pernah di-stage** | Itu catatan kerja alat, bukan bagian aplikasi. |

---

## 3. Yang sudah selesai

### 3.1 Fondasi dependensi — commit `a0f379e`

- `phpoffice/phpspreadsheet ^5.10` (5 paket, tanpa konflik, tanpa advisory)
- `laravel/reverb ^1.12` (13 paket, tanpa konflik, tanpa advisory)
- `laravel-echo` + `pusher-js` (npm)
- `config/broadcasting.php`, `config/reverb.php`, `routes/channels.php`
- `resources/js/echo.js`, registrasi `channels` di `bootstrap/app.php`
- Kunci `REVERB_*` dan `VITE_REVERB_*` di `.env.example`

Diverifikasi: `php artisan reverb:start` benar-benar mengikat `127.0.0.1:8080`
di Windows (ReactPHP hanya butuh `stream_*`; ekstensi `sockets`/`pcntl`/`posix`
tidak diperlukan). `npm run build` sukses dan kode Pusher/Echo ikut ter-bundle.
Route bertambah satu menjadi 53 karena `broadcasting/auth`.

### 3.2 Skema — commit `bcd8fd9`

| Migrasi | Isi |
|---|---|
| `..._create_notifications_table` | tabel `notifications` (uuid, type, morphs, data, read_at) |
| `..._add_stok_to_obat_table` | `obat.stok` integer default 0 |
| `..._add_pembayaran_to_periksa_table` | `status_pembayaran` enum(belum/menunggu/lunas), `bukti_pembayaran`, `diverifikasi_pada`, `diverifikasi_oleh` |
| `..._add_status_to_daftar_poli_table` | `daftar_poli.status` enum(menunggu/diperiksa/selesai) |

Semua aditif. Model `Obat`, `Periksa`, `DaftarPoli` diperbarui mengikuti kolom
baru beserta konstanta status.

### 3.3 Data demo — commit `16ccfe0`

`DemoSeeder` mengisi seluruh tabel dengan data sintetis dan **idempotent**
(dijalankan 3×, jumlah baris tidak berubah):

| Tabel | Jumlah |
|---|---|
| poli | 6 |
| users | 31 (1 admin, 8 dokter, 22 pasien) |
| jadwal_periksa | 14 |
| obat | 16 (dengan stok & harga) |
| daftar_poli | 54 (12 menunggu, 12 diperiksa, 30 selesai) |
| periksa | 42 (7 belum, 5 menunggu, 30 lunas) |
| detail_periksa | 82 |
| notifications | 8 (kedua jenis) |

Juga diperbaiki: `UserSeeder` memakai `firstOrCreate`, `UserFactory` memakai
kolom `nama`/`no_ktp`/`no_hp`/`no_rm` yang benar (sebelumnya memakai `name`
dan `email_verified_at` yang tidak ada di tabel), dan seluruh pasien kini
punya `no_rm`.

### 3.4 Perbaikan data manual

- Password `dokter@gmail.com` dikembalikan ke `dokter` (sebelumnya `12345678`
  akibat perubahan manual di luar seeder). Diverifikasi dengan `Hash::check`.

---

## 4. Rencana commit berikutnya

Satu commit = satu lingkup jelas. Nomor menandai urutan pengerjaan.

### C1 · `fix(periksa): scope patient examination to the logged-in doctor`

Menambahkan validasi `id_daftar_poli` pada `PeriksaPasienController@store()`
dan pemeriksaan kepemilikan pada `create()`.

- **Masalah**: `store()` hanya memvalidasi `obat_json`, `catatan`,
  `biaya_periksa`. `id_daftar_poli` diterima apa adanya, sehingga dokter A
  dapat menyimpan pemeriksaan atas pendaftaran milik dokter B. Sudah dibuktikan
  lewat probe: `[PROBE foreign] status=302 periksa_created=yes
  target_milik_dokterB=1`.
- **Perbaikan**: validasi `id_daftar_poli` harus `exists` **dan** jadwalnya
  milik dokter yang login; `create()` menolak `$id` yang bukan miliknya.
- **Kriteria selesai**: test baru membuktikan request lintas dokter ditolak
  (bukan 302 sukses) dan tidak ada baris `periksa` yang terbentuk; test lama
  tetap lulus.

### C2 · `fix(ui): read user name from nama column and support message flash keys`

- `header.blade.php` membaca `auth()->user()->nama` (bukan `name`).
- Layout menerima `success`, `error`, `message`, dan `type`, sehingga controller
  yang mengirim `message`/`type` ikut tampil tanpa perlu diubah.
- **Kriteria selesai**: test memastikan nama user tampil di header dan flash
  `message` muncul di halaman.

### C3 · `fix(jadwal-periksa): scope schedule mutations to the logged-in doctor`

`edit()`, `update()`, `destroy()` dibatasi ke jadwal milik dokter yang login.
Hanya tiga baris scoping yang disentuh, agar tidak bentrok dengan WIP pengguna.

- **Kriteria selesai**: test membuktikan dokter lain mendapat 404.

### C4 · `feat(profile): add password change for all roles`

Menu **Profil** untuk admin, dokter, dan pasien.

- `UpdatePasswordRequest`: `current_password` (`required|current_password`),
  `password` (`required|min:8|confirmed|different:current_password`).
- `ProfileController@edit/@update`, route `GET/PUT /profile` di luar ketiga
  grup role, menu Profil di sidebar.
- Password disimpan ter-hash; pengguna hanya bisa mengubah miliknya sendiri.
- **Kriteria selesai**: test untuk tiap aturan validasi (password lama salah,
  kurang dari 8, konfirmasi beda, sama dengan lama) dan test bahwa
  `Hash::check` lulus setelah perubahan.

### C5 · `feat(inventory): add stok to obat and expose it in admin CRUD`

Kolom stok muncul di form create/edit dan tabel index obat.
**Catatan**: file `ObatController` dan dua view obat sedang diubah pengguna,
jadi commit ini menyentuh baris seminimal mungkin dan menunggu WIP itu selesai
atau di-commit lebih dulu.

### C6 · `feat(export): add spreadsheet export for admin data`

`SpreadsheetExport` abstrak + export Dokter, Pasien, Obat (dengan kolom
**stok** dan **harga**). Route export **dideklarasikan sebelum** route resource,
kalau tidak `dokter/{dokter}` akan menelannya.

### C7 · `feat(export): add doctor schedule and examination history exports`

Export Jadwal Periksa (hanya milik dokter yang login) dan Riwayat Pasien
(hanya pasien yang diperiksa dokter tersebut), mengikuti pola scoping yang
sudah dipakai `RiwayatPasienController`.

### C8 · `feat(payments): add payment status and proof upload`

- Pasien: menu **Pembayaran**, melihat tagihan dari hasil periksa, mengunggah
  bukti (`image|mimes:jpg,jpeg,png|max:2048`).
- Admin: daftar tagihan menunggu verifikasi, melihat bukti, konfirmasi →
  status menjadi `lunas`.
- Bukti disimpan di disk `local` dan disajikan lewat route controller yang
  berotorisasi (Laravel sudah menyediakan `storage.local`), sehingga tidak
  bergantung pada `storage:link` yang belum pernah dijalankan.

### C9 · `feat(notifications): add database notifications for payment events`

- `PembayaranLunas` (ke pasien) dan `BuktiPembayaranDiunggah` (ke dokter),
  keduanya kanal `database` dan tidak di-queue.
- Lonceng di header dengan jumlah belum dibaca, halaman notifikasi terbaru di
  atas, penanda belum dibaca, tombol tandai dibaca.
- Semua akses lewat `$request->user()->notifications()` sehingga pengguna tidak
  bisa melihat atau menandai notifikasi orang lain. Satu kejadian = satu
  notifikasi.

### C10 · `feat(queue): track queue status and served number`

- `PeriksaPasienController@store()` mengubah status pendaftaran menjadi
  `diperiksa` di dalam transaksi.
- `PoliController@submit()` menolak pendaftaran kedua saat masih ada pendaftaran
  aktif, dan memakai `lockForUpdate` + `MAX(no_antrian)+1` agar nomor tidak
  bentrok.

### C11 · `feat(dashboard): build patient dashboard with active queue and schedule table`

- `Pasien\DashboardController@index` menggantikan closure route.
- Banner antrian aktif (poli, dokter, jadwal, nomor sendiri, nomor dilayani)
  atau pesan kosong bila tidak ada antrian aktif.
- Tabel jadwal: no, poli, dokter, hari, jam periksa, nomor dilayani; tiap baris
  membawa `data-jadwal-id` untuk diperbarui Echo.

### C12 · `feat(queue): broadcast live queue updates with reverb and echo`

- `AntrianDiperbarui` (`ShouldBroadcastNow`) pada channel publik `antrian`.
- `@push('scripts')` memperbarui hanya sel nomor dilayani, tanpa reload.
- Halaman tetap benar bila Reverb tidak berjalan (D9).

### C13 · `feat(history): add patient registration history`

Menu **Riwayat Pendaftaran** di sidebar pasien; daftar pendaftaran terbaru di
atas dengan poli, dokter, tanggal jadwal, nomor antrian, status; tombol Detail
ke halaman berisi catatan dokter, daftar obat, dan total biaya. Query memakai
eager loading agar tidak N+1.

### C14 · `docs: add readme, feature documentation, and presentation material`

`README.md` ditulis ulang; `docs/FITUR.md`, `docs/PRESENTASI.md`,
`docs/CHECKLIST.md`, `docs/SUBMISSION.md`; PDF pengumpulan dibuat lewat
pandoc → tectonic (keduanya tersedia di mesin ini).

---

## 5. Test yang direncanakan

Semua di `tests/Feature/`, memakai `User::create` + `Hash::make` mengikuti pola
test yang sudah ada (bukan factory, meski factory sudah diperbaiki).

| File | Menguji |
|---|---|
| `PeriksaPasienScopeTest` | C1 |
| `HeaderNamaTest` | C2 |
| `JadwalPeriksaScopeTest` | C3 |
| `ProfilePasswordTest` | C4 |
| `ObatStokTest` | C5 |
| `AdminExportTest` | C6 |
| `DokterExportTest` | C7 |
| `PembayaranTest` | C8 |
| `NotifikasiTest` | C9 |
| `AntrianStatusTest` | C10 |
| `PasienDashboardTest` | C11 |
| `AntrianBroadcastTest` | C12 |
| `RiwayatPendaftaranTest` | C13 |

---

## 6. Risiko dan penanganan

| Risiko | Penanganan |
|---|---|
| Reverb tidak jalan saat demo | Sudah diverifikasi berjalan di mesin ini; dashboard tetap benar tanpa Reverb (D9). |
| MySQL mati saat demo | Data demo sudah ter-seed; cukup start MySQL dari XAMPP lalu `php artisan serve` + `php artisan reverb:start`. |
| `periksa.id_daftar_poli` tidak punya unique index | Memakai transaksi + pemeriksaan keberadaan, bukan unique index, karena data dev lama bisa saja sudah duplikat dan migrasi akan gagal. |
| C3/C5 bersinggungan dengan WIP pengguna | Menyentuh baris seminimal mungkin; WIP tidak dibalikkan. |
| Nomor antrian bentrok saat dua pasien mendaftar bersamaan | `lockForUpdate` + `MAX+1` di dalam transaksi (C10). |

---

## 7. Asumsi

- Nama, NIM, dan tautan repository pada dokumen pengumpulan masih placeholder
  sampai diisi.
- Tanggal presentasi tidak tercantum di PDF, jadi tidak dikarang.
- Pengumpulan lewat LMS Bengkel Koding paling lambat H-1 sebelum presentasi.
- Tidak ada `git push` sama sekali; seluruh commit bersifat lokal.
