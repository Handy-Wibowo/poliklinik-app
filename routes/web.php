<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminPoliController;
use App\Http\Controllers\Admin\DokterController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ObatController;
use App\Http\Controllers\Admin\PasienController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Dokter\JadwalPeriksaController;
use App\Http\Controllers\Dokter\ExportController as DokterExportController;
use App\Http\Controllers\Pasien\PoliController;
use App\Http\Controllers\Pasien\DashboardController as DashboardPasienController;
use App\Http\Controllers\Pasien\RiwayatPendaftaranController;
use App\Http\Controllers\Pasien\PembayaranController as PasienPembayaranController;
use App\Http\Controllers\Dokter\PeriksaPasienController;
use App\Http\Controllers\Dokter\RiwayatPasienController;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Profil tersedia untuk semua role, jadi berada di luar ketiga grup role.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Notifikasi juga lintas role: setiap pengguna hanya melihat miliknya sendiri.
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifikasi.read-all');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'markRead'])->name('notifikasi.read');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('admin.dashboard');

    // Export dideklarasikan SEBELUM route resource supaya tidak tertelan
    // wildcard seperti admin/dokter/{dokter}.
    Route::get('/export/dokter', [ExportController::class, 'dokter'])->name('admin.export.dokter');
    Route::get('/export/pasien', [ExportController::class, 'pasien'])->name('admin.export.pasien');
    Route::get('/export/obat', [ExportController::class, 'obat'])->name('admin.export.obat');

    Route::resource('polis', AdminPoliController::class)->except('show');
    Route::resource('dokter', DokterController::class);
    Route::resource('pasien', PasienController::class);
    Route::resource('obat', ObatController::class);

    // Verifikasi pembayaran (fitur 6).
    Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('admin.pembayaran.index');
    Route::get('/pembayaran/{periksa}/bukti', [AdminPembayaranController::class, 'bukti'])
        ->name('admin.pembayaran.bukti');
    Route::post('/pembayaran/{periksa}/verifikasi', [AdminPembayaranController::class, 'verifikasi'])
        ->name('admin.pembayaran.verifikasi');
});

Route::middleware(['auth', 'role:dokter'])->prefix('dokter')->group(function () {
    Route::get('/dashboard', function () {
        return view('dokter.dashboard');
    })->name('dokter.dashboard');

    // Export dokter juga harus berada sebelum resource supaya tidak tertelan
    // wildcard jadwal-periksa/{jadwal_periksa}.
    Route::get('/export/jadwal-periksa', [DokterExportController::class, 'jadwalPeriksa'])
        ->name('dokter.export.jadwal-periksa');
    Route::get('/export/riwayat-pasien', [DokterExportController::class, 'riwayatPasien'])
        ->name('dokter.export.riwayat-pasien');
    Route::resource('jadwal-periksa', JadwalPeriksaController::class)->except('show');
        Route::get('/periksa-pasien', [PeriksaPasienController::class, 'index'])
        ->name('periksa-pasien.index');

    Route::post('/periksa-pasien', [PeriksaPasienController::class, 'store'])
        ->name('periksa-pasien.store');

    Route::get('/periksa-pasien/{id}', [PeriksaPasienController::class, 'create'])
        ->name('periksa-pasien.create');
    Route::get('/riwayat-pasien', [RiwayatPasienController::class, 'index'])->name('riwayat-pasien.index');
    Route::get('/riwayat-pasien/{id}', [RiwayatPasienController::class, 'show'])->name('riwayat-pasien.show');
});

Route::middleware(['auth', 'role:pasien'])->prefix('pasien')->group(function () {
    Route::get('/dashboard', [DashboardPasienController::class, 'index'])->name('pasien.dashboard');

    Route::get('/daftar', [PoliController::class, 'get'])->name('pasien.daftar');
    Route::post('/daftar', [PoliController::class, 'submit'])
        ->name('pasien.daftar.submit');

    // Pembayaran (fitur 6).
    Route::get('/pembayaran', [PasienPembayaranController::class, 'index'])->name('pembayaran.index');
    Route::post('/pembayaran/{periksa}/bukti', [PasienPembayaranController::class, 'upload'])
        ->name('pembayaran.upload');

    // Riwayat pendaftaran poli (fitur 3).
    Route::get('/riwayat-pendaftaran', [RiwayatPendaftaranController::class, 'index'])
        ->name('riwayat-pendaftaran.index');
    Route::get('/riwayat-pendaftaran/{id}', [RiwayatPendaftaranController::class, 'show'])
        ->name('riwayat-pendaftaran.show');
});
