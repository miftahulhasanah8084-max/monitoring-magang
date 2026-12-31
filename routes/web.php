<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroupJadwalController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\InstansiController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\PemantauanController;
use App\Http\Controllers\PembimbingController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SiswaPortalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();

        if ((int) $user->id_role === 2) {
            return app(SiswaPortalController::class)->dashboard();
        }

        return match ((int) $user->id_role) {
            1 => view('dashboard.admin'),
            3 => view('dashboard.pembimbing'),
            4 => view('dashboard.guru'),
            default => view('dashboard.siswa'),
        };
    })->name('dashboard');

    Route::middleware('siswa')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/dashboard', [SiswaPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/absen', [SiswaPortalController::class, 'absen'])->name('absen');
        Route::post('/absen', [SiswaPortalController::class, 'simpanAbsen'])->name('absen.simpan');
        Route::get('/riwayat', [SiswaPortalController::class, 'riwayat'])->name('riwayat');
        Route::get('/izin', [SiswaPortalController::class, 'izin'])->name('izin');
        Route::post('/izin', [SiswaPortalController::class, 'simpanIzin'])->name('izin.simpan');
        Route::delete('/izin/{presensi}', [SiswaPortalController::class, 'batalkanIzin'])->name('izin.batalkan');
        Route::get('/jurnal', [SiswaPortalController::class, 'jurnal'])->name('jurnal');
        Route::post('/jurnal', [SiswaPortalController::class, 'simpanJurnal'])->name('jurnal.simpan');
        Route::patch('/jurnal/{jurnal}', [SiswaPortalController::class, 'updateJurnal'])->name('jurnal.update');
        Route::delete('/jurnal/{jurnal}', [SiswaPortalController::class, 'hapusJurnal'])->name('jurnal.hapus');
        Route::get('/profil', [SiswaPortalController::class, 'profil'])->name('profil');
        Route::patch('/profil', [SiswaPortalController::class, 'updateProfil'])->name('profil.update');
        Route::post('/profil/foto', [SiswaPortalController::class, 'updateFoto'])->name('profil.foto');
        Route::patch('/profil/password', [SiswaPortalController::class, 'updatePassword'])->name('profil.password');
    });

    Route::middleware('admin')->group(function () {
        Route::resource('akun', AkunController::class)->except(['show']);
        Route::resource('instansi', InstansiController::class)->except(['show']);
        Route::resource('siswa', SiswaController::class)->except(['show']);
        Route::resource('group-jadwal', GroupJadwalController::class)->except(['show', 'create', 'edit']);
        Route::resource('jadwal', JadwalController::class)->except(['show', 'create', 'edit']);
        Route::post('hari-libur/simpan-semua', [HariLiburController::class, 'simpanSemua'])->name('hari-libur.simpan-semua');
        Route::post('hari-libur/simpan-semua-tahun', [HariLiburController::class, 'simpanSemuaTahun'])->name('hari-libur.simpan-semua-tahun');
        Route::get('pemantauan', [PemantauanController::class, 'index'])->name('pemantauan.index');
        Route::patch('pemantauan/izin/{presensi}', [PemantauanController::class, 'putuskanIzin'])->name('pemantauan.izin.putuskan');
        Route::patch('pemantauan/jurnal/{jurnal}', [PemantauanController::class, 'catatanJurnal'])->name('pemantauan.jurnal.catatan');
        Route::resource('hari-libur', HariLiburController::class)->except(['show', 'create', 'edit']);
    });

    Route::middleware('pembimbing')->prefix('pembimbing')->name('pembimbing.')->group(function () {
        Route::get('/jurnal', [PembimbingController::class, 'jurnal'])->name('jurnal');
        Route::patch('/jurnal/{jurnal}/catatan', [PembimbingController::class, 'catatanJurnal'])->name('jurnal.catatan');
    });
});
