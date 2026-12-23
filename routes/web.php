<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroupJadwalController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\InstansiController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();

        return match ((int) $user->id_role) {
            1 => view('dashboard.admin'),
            2 => view('dashboard.siswa'),
            3 => view('dashboard.pembimbing'),
            4 => view('dashboard.guru'),
            default => view('dashboard.siswa'),
        };
    })->name('dashboard');

    Route::middleware('admin')->group(function () {
        Route::resource('akun', AkunController::class)->except(['show']);
        Route::resource('instansi', InstansiController::class)->except(['show']);
        Route::resource('siswa', SiswaController::class)->except(['show']);
        Route::resource('group-jadwal', GroupJadwalController::class)->except(['show', 'create', 'edit']);
        Route::resource('jadwal', JadwalController::class)->except(['show', 'create', 'edit']);
        Route::post('hari-libur/simpan-semua', [HariLiburController::class, 'simpanSemua'])->name('hari-libur.simpan-semua');
        Route::resource('hari-libur', HariLiburController::class)->except(['show', 'create', 'edit']);
    });
});
