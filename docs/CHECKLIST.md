# Checklist Kepatuhan terhadap Soal

Rujukan: `SOAL_FT_WD_GANJIL_2026_2027.pdf` §C.1–§C.8 dan §D.
Status per **14 commit lokal** di branch `fast-track-assignment` (belum ada yang
di-push).

---

## A. Prasyarat

| Butir | Status | Bukti |
| --- | --- | --- |
| Proyek sudah melalui pertemuan 5 (Daftar Poli, Periksa Pasien, Riwayat Pasien) | ✅ | `daftar_poli`, `periksa`, `detail_periksa` sudah ada sejak commit `98f152d`; controller `PoliController`, `PeriksaPasienController`, `RiwayatPasienController` sudah berfungsi |

---

## B. §C.1 Dashboard Pasien

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Banner antrian aktif: poli, dokter, jadwal periksa, nomor antrian pasien | ✅ | `resources/views/pasien/dashboard.blade.php` blok "Antrian Aktif Anda" |
| Banner menampilkan nomor yang sedang dilayani | ✅ | blok "Sedang Dilayani" dengan `data-jadwal-id` |
| Tabel jadwal: no, poli, dokter, hari, jam periksa, nomor sedang dilayani | ✅ | header diuji `assertSeeInOrder(['No','Poli','Dokter','Hari','Jam Periksa','Sedang Dilayani'])` |
| Banner disembunyikan / pesan kosong bila tidak ada antrian aktif | ✅ | "Anda belum terdaftar pada antrian mana pun." |
| Pasien tidak boleh mendaftar dua poli sekaligus | ✅ | `PoliController@submit` menolak bila ada baris `menunggu`/`diperiksa`; diuji `test_cannot_register_twice_while_active` |
| Boleh mendaftar lagi setelah pemeriksaan selesai | ✅ | diuji `test_can_register_again_after_previous_is_selesai` |
| Nomor dilayani diperbarui tanpa reload | ✅ | Fitur 4 (Reverb + Echo) |

---

## C. §C.2 Notifikasi

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Ikon lonceng di navbar dengan jumlah belum dibaca | ✅ | `resources/views/components/partials/header.blade.php` |
| Halaman berisi daftar notifikasi terbaru lebih dulu + pesan + waktu | ✅ | `notifikasi/index.blade.php`, `orderByDesc('created_at')` |
| Notifikasi belum dibaca tampil berbeda | ✅ | border kiri biru + chip "Baru" |
| Tombol tandai sudah dibaca | ✅ | `notifikasi.read` per kartu, `notifikasi.read-all` untuk semua |
| Pesan kosong bila tidak ada notifikasi | ✅ | "Belum ada notifikasi." |
| Memakai kelas `Notification` bawaan Laravel | ✅ | `App\Notifications\PembayaranLunas`, `BuktiPembayaranDiunggah` |
| Channel `database`, tabel `notifications` | ✅ | `via()` → `['database']`; migrasi `2026_10_22_123807_create_notifications_table.php` |
| Minimal 2 jenis: pasien saat lunas, dokter saat bukti diunggah | ✅ | dua kelas notifikasi berbeda |
| Hanya penerima yang bisa melihat / menandai | ✅ | semua lewat `$request->user()->notifications()`; notifikasi orang lain → 404 |
| Satu event = satu notifikasi (tanpa duplikat) | ✅ | guard status `lunas`; mutasi `if (false)` membuat tes gagal |
| Tampilan saat page-load sudah cukup (real-time tidak wajib) | ✅ | tidak ada broadcasting untuk notifikasi |
| **Tambahan (di luar soal):** lonceng berupa dropdown, bukan tautan | ✅ | `<details id="dropdownNotifikasi">`; data dari view composer `AppServiceProvider` (maks 5); parameter `kembali` dibatasi ke URL internal; `NotifikasiDropdownTest` 8 tes |

---

## D. §C.3 Riwayat Pendaftaran Poli

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Halaman berisi seluruh pendaftaran pasien yang login | ✅ | `RiwayatPendaftaranController@index` |
| Urut terbaru lebih dulu | ✅ | `orderByDesc('id')`; diuji |
| Menampilkan nama poli, nama dokter, tanggal jadwal, nomor antrian, status pemeriksaan | ✅ | header diuji `assertSeeInOrder` |
| Tombol Detail bila sudah diperiksa | ✅ | tombol hanya dirender bila `periksas->first() !== null` |
| Halaman detail: catatan dokter, daftar obat, total biaya | ✅ | `riwayat-pendaftaran/show.blade.php` |
| Menu "Riwayat Pendaftaran" di sidebar pasien | ✅ | `sidebar.blade.php` blok PASIEN |
| Pengambilan data efisien, tidak berlebihan | ✅ | eager loading; batas 15 query diuji untuk 10 baris |

---

## E. §C.4 Sistem Antrian Real-Time

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Tabel antrian di dashboard pasien diperbarui otomatis tanpa reload | ✅ | `resources/js/antrian.js` |
| Menampilkan nomor antrian yang sedang dipanggil per poli | ✅ | kolom "Sedang Dilayani" per jadwal |
| Memakai Laravel Reverb sebagai WebSocket server | ✅ | `laravel/reverb` v1.12.0, `config/reverb.php`, `php artisan reverb:start` |
| Memakai Laravel Echo di frontend | ✅ | `laravel-echo` + `pusher-js`, `resources/js/echo.js` |
| Terbukti berjalan | ✅ | server bind 127.0.0.1:8080, upgrade HTTP 101, frame `antrian.diperbarui` diterima |

---

## F. §C.5 Export Excel

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Tombol export di Data Dokter (Admin) | ✅ | `admin.export.dokter` |
| Tombol export di Data Pasien (Admin) | ✅ | `admin.export.pasien` |
| Tombol export di Data Obat (Admin) **termasuk kolom stok dan harga** | ✅ | `ObatExport` heading `Harga (Rp)` + `Stok`; kolom `stok` ditambah lewat migrasi |
| Tombol export di Jadwal Periksa, hanya jadwal dokter yang login | ✅ | `dokter.export.jadwal-periksa`, `id_dokter` dari sesi |
| Tombol export di Riwayat Pasien, hanya pasien yang diperiksa dokter itu | ✅ | `dokter.export.riwayat-pasien`, `whereHas(... id_dokter ...)` |

---

## G. §C.6 Upload Bukti Pembayaran

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Menu "Pembayaran" di sidebar pasien | ✅ | `sidebar.blade.php` blok PASIEN |
| Pasien melihat tagihan hasil pemeriksaan | ✅ | kartu tagihan dengan rincian obat + total |
| Pasien mengunggah foto bukti | ✅ | `pembayaran.upload`, validasi `image|mimes:jpg,jpeg,png|max:2048` |
| Admin melihat daftar tagihan menunggu verifikasi | ✅ | `admin.pembayaran.index?status=menunggu` (default) |
| Admin dapat melihat bukti yang diunggah | ✅ | `admin.pembayaran.bukti` (stream dari disk privat) |
| Admin mengonfirmasi pembayaran | ✅ | `admin.pembayaran.verifikasi` |
| Status menjadi lunas setelah konfirmasi | ✅ | `status_pembayaran = STATUS_LUNAS` + `diverifikasi_pada` + `diverifikasi_oleh` |

---

## H. §C.7 Ganti Password

| Ketentuan | Status | Bukti |
| --- | --- | --- |
| Menu Profil dapat diakses semua peran | ✅ | route `profile.edit` di luar tiga grup role; item sidebar bersama |
| Form: password lama, password baru, konfirmasi | ✅ | `resources/views/profile/edit.blade.php` |
| Pesan sukses saat berhasil | ✅ | "Password berhasil diubah." |
| Pesan error jelas per field saat validasi gagal | ✅ | `@error('…')` di bawah tiap field |
| Password lama wajib dan harus cocok | ✅ | `required|current_password` |
| Password baru minimal 8 karakter dan sama dengan konfirmasi | ✅ | `min:8|confirmed` |
| Password baru harus berbeda dari yang lama | ✅ | `different:current_password` |
| Disimpan sebagai hash, bukan plaintext | ✅ | cast `'password' => 'hashed'`; diuji `Hash::check` |
| Pengguna hanya dapat mengubah password sendiri | ✅ | controller memakai `$request->user()` |
| Validasi di sisi server (Form Request) | ✅ | `App\Http\Requests\UpdatePasswordRequest` |

---

## I. §D Pengumpulan

| Ketentuan | Status | Catatan |
| --- | --- | --- |
| Dikumpulkan lewat LMS Bengkel Koding | ⬜ | dilakukan pemilik akun |
| Paling lambat H-1 sebelum sesi presentasi | ⬜ | tanggal presentasi tidak tercantum di soal |
| Format PDF berisi Nama, NIM, link GitHub, dokumentasi tiap fitur | ✅ sumber siap | `docs/SUBMISSION.md` → `docs/submission.pdf` |

**Nama dan NIM masih placeholder** — isi sebelum mengumpulkan (lihat
`docs/SUBMISSION.md`).

---

## J. Status Teknis

| Butir | Status |
| --- | --- |
| `php artisan test` | ✅ 165 passed (548 assertions) |
| `npm run build` | ✅ exit 0 |
| `php artisan migrate` | ✅ 15 migrasi |
| `php artisan db:seed` | ✅ idempoten (tiga kali berturut identik) |
| Jumlah route | ✅ 70 |
| Commit lokal per fitur | ✅ 26 commit di atas `origin/main`, belum di-push |
| Ada push ke remote | ❌ tidak ada (sesuai instruksi) |

---

## K. Kesenjangan yang Diketahui

| Kesenjangan | Dampak | Rencana |
| --- | --- | --- |
| Nama, NIM, dan URL repositori di dokumen pengumpulan masih placeholder | Pengumpulan tidak lengkap bila tidak diisi | Isi manual sebelum submit |
| `laravel/framework` 12.69.2, bukan 13 seperti klaim soal | Tidak ada fitur terdampak | Dijelaskan di README §8 |
| `storage:link` tidak dijalankan | Disengaja — bukti disajikan lewat route ber-otorisasi | Tidak perlu diperbaiki |
| `npm audit` melaporkan 4 kerentanan pada tooling dev (`concurrently`, `source-map-js`, `follow-redirects`) | Tidak menyentuh runtime produksi/demo | Tidak diperbaiki (di luar lingkup tugas) |
