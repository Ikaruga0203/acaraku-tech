<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DetailEventController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\TiketController;
use Illuminate\Support\Facades\Route;

// ---------- Peserta (publik) ----------
Route::redirect('/', '/katalog');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');                       // P01
Route::get('/event/{id_event}', [DetailEventController::class, 'show'])->whereNumber('id_event')->name('event.detail');   // P02
Route::get('/event/{id_event}/registrasi', [RegistrasiController::class, 'create'])->whereNumber('id_event')->name('registrasi');   // P03
Route::post('/event/{id_event}/registrasi', [RegistrasiController::class, 'store'])->whereNumber('id_event')
    ->middleware('throttle:30,1')->name('registrasi.simpan');

// P04 - tautan tiket ditandatangani (signed URL)
Route::middleware('signed')->prefix('tiket/{tiket}')->whereNumber('tiket')->group(function () {
    Route::get('/', [TiketController::class, 'show'])->name('tiket.show');
    Route::get('/unduh', [TiketController::class, 'unduh'])->name('tiket.unduh');
    Route::post('/kirim-ulang', [TiketController::class, 'kirimUlang'])->name('tiket.kirim');
});

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->group(function () {
    // P05
    Route::get('/login', [Admin\AuthController::class, 'formLogin'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->name('login.proses');
    Route::get('/daftar', [Admin\AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [Admin\AuthController::class, 'daftar'])->name('daftar.proses');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');

        // P06
        Route::get('/event', [Admin\EventController::class, 'index'])->name('event.index');
        Route::get('/event/buat', [Admin\EventController::class, 'create'])->name('event.create');
        Route::post('/event', [Admin\EventController::class, 'store'])->name('event.store');
        Route::post('/event/status', [Admin\EventController::class, 'ubahStatus'])->name('event.status');
        Route::get('/event/{id_event}/ubah', [Admin\EventController::class, 'edit'])->whereNumber('id_event')->name('event.edit');
        Route::put('/event/{id_event}', [Admin\EventController::class, 'update'])->whereNumber('id_event')->name('event.update');

        // P07
        Route::get('/ekspor', [Admin\EksporController::class, 'index'])->name('ekspor');
    });
});
