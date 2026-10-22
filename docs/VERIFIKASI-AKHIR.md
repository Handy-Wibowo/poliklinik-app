# Verifikasi akhir lima penilaian

Berkas ini mencatat perintah yang benar-benar dijalankan, keluaran aslinya, dan vonis per
penilaian. Semua keluaran di bawah disalin dari terminal, bukan disusun dari ingatan.

Lingkungan: Windows, PHP 8.4.27 (ZTS x64), Laravel 12.69.2, MariaDB 10.4.32.
Cabang `fast-track-assignment`, HEAD `98167f2`, 18 commit di atas `origin/main`, tidak ada push.

## 1. Suite uji penuh

```
php artisan test
```

Keluaran (akhir):

```
  PASS  Tests\Feature\RiwayatPendaftaranTest
  ...
  Tests:    123 passed (393 assertions)
  Duration: 9.02s
```

Tidak ada kegagalan, tidak ada uji yang dilewati. Tiga belas uji asli masih lulus.

## 2. Cross-doctor write

Uji terfokus ada di `tests/Feature/PeriksaPasienScopeTest.php` (lima uji, ikut dalam suite di
atas). Probe terpisah mengulang serangan yang dulu berhasil:

```
1_cross_doctor_status=404
1_periksa_rows_before=0
1_periksa_rows_after=0
1_owner_status=302
1_owner_periksa_created=yes
1_owner_biaya=155000
```

Dokter B mengirim `POST /dokter/periksa-pasien` dengan `id_daftar_poli` milik jadwal dokter A:
permintaan ditolak 404 dan **nol** baris `periksa` dibuat. Dokter pemilik tetap bisa menyimpan
(302, baris dibuat, biaya 5.000 + 150.000 = 155.000). Kondisi pembatalan ("permintaan lintas
dokter ditolak dan tidak ada baris periksa") tidak terpenuhi.

Sebagai pembanding, sebelum perbaikan C1 probe lama mencetak
`[PROBE foreign] status=302 periksa_created=yes daftar_poli=1 target_milik_dokterB=1`.

**Vonis: didukung.**

## 3. Derived served number

Uji terfokus ada di `tests/Feature/AntrianStatusTest.php` (sebelas uji, ikut dalam suite).
Probe mengukur langsung `JadwalPeriksa::nomorDilayani()`:

```
2_after_own_exam=1
2_with_waiting_row=1
2_after_status_selesai=1
2_after_next_diperiksa=2
2_other_schedule=null
```

- Satu baris `diperiksa` nomor 1 -> nomor dilayani 1.
- Menambah baris `menunggu` nomor 2 tidak menaikkannya (tetap 1).
- Status 1 berubah `diperiksa` -> `selesai`: tetap 1, tidak mundur.
- Baris nomor 2 menjadi `diperiksa`: naik ke 2.
- Jadwal lain yang belum melayani siapa pun: `null`.

Jadi nomor dilayani memang `MAX(no_antrian)` atas status `diperiksa`/`selesai` per jadwal, dan
tidak pernah turun. Kondisi pembatalan tidak terpenuhi.

**Vonis: didukung.**

## 4. Reverb on Windows

`php artisan reverb:start --host=127.0.0.1 --port=8080` dijalankan sebagai job latar.
Port terikat:

```
LocalAddress LocalPort OwningProcess
127.0.0.1         8080         11220
```

Lalu probe membuka WebSocket sungguhan ke channel publik `antrian` dan menyiarkan
`App\Events\AntrianDiperbarui`:

```
reverb_key=poliklinik-key
upgrade_status=HTTP/1.1 101 Switching Protocols
frame_connection={"event":"pusher:connection_established","data":"{\"socket_id\":\"423989955.551256909\",\"activity_timeout\":30}"}
frame_subscribe={"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"antrian"}
dispatch_ms=53
frame_event={"event":"antrian.diperbarui","data":"{\"id_jadwal\":777,\"id_poli\":3,\"nomor\":42}","channel":"antrian"}
has_id_jadwal=yes
has_nomor=yes
has_identity=no
RESULT=OK
```

Handshake 101, langganan channel berhasil, dan frame `antrian.diperbarui` benar-benar diterima
53 ms setelah dispatch, berisi `id_jadwal`, `id_poli`, `nomor`, dan **tanpa** identitas pasien.
Setelah probe, server dimatikan dan port 8080 kembali kosong (0 listener). Kondisi pembatalan
tidak terpenuhi.

**Vonis: didukung.**

## 5. Proof streaming

Probe menulis PNG 70 byte ke `storage/app/private/bukti-pembayaran/probe-final.png`, menautkannya
ke satu baris `periksa`, lalu meminta route `admin.pembayaran.bukti` sebagai admin:

```
4_bukti_status=200
4_content_type=image/png
4_bytes_expected=70
4_bytes_received=70
4_bytes_identical=yes
4_public_storage_symlink=absent
4_disk_root=E:\Kuliah\Semester 7\Bengkod\poliklinik-app\storage\app/private\
```

Status 200, tipe `image/png`, dan 70 byte yang keluar **identik** dengan yang ditulis, padahal
symlink `public/storage` tidak ada. Berkas probe dihapus lagi setelah pengukuran. Uji
`tests/Feature/PembayaranTest.php` menutup sisi otorisasi (pasien lain 403, tanpa bukti 404,
admin saja). Kondisi pembatalan tidak terpenuhi.

**Vonis: didukung.**

## 6. Notification exactly once

Uji terfokus ada di `tests/Feature/NotifikasiTest.php` (sebelas uji, ikut dalam suite). Probe
menghitung baris `notifications` setelah verifikasi pembayaran, dua kali:

```
5_verify_status=302
5_after_first_verify=1
5_periksa_status_pembayaran=lunas
5_second_verify_status=302
5_after_second_verify=1
5_queue_connection=sync
5_notification_type=App\Notifications\PembayaranLunas
```

Satu peristiwa -> tepat satu baris, pada penerima yang benar, dengan `QUEUE_CONNECTION=sync`
sehingga tidak perlu queue worker. Verifikasi kedua tidak menambah baris. Kondisi pembatalan
tidak terpenuhi.

**Vonis: didukung.**

## Catatan cara pengukuran

- Tiga kesalahan probe ditemukan dan diperbaiki sebelum angka di atas sah:
  1. `Auth::login()` di CLI gagal karena `SessionGuard` butuh request di container; diperbaiki
     dengan `$app->instance('request', Request::create('/', 'GET'))`.
  2. Isi `StreamedResponse` tidak terbaca lewat `getContent()` (selalu kosong); diperbaiki
     dengan menjalankan `sendContent()` di dalam `ob_start()`.
  3. Urutan probe diperbaiki: bukti harus diunggah lebih dulu, karena verifikasi menolak 422
     bila belum ada bukti.
- Probe memakai sqlite `:memory:` dengan `migrate --force`, jadi data demo di `poliklinik_db`
  tidak tersentuh.
- Berkas probe `probe_verifikasi.php` dan `probe_reverb.php` dihapus setelah pengukuran; isi
  dan keluarannya tercatat di sini.
