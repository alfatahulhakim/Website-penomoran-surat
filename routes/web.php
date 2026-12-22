<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
    Route::get('/surat/booking', [SuratController::class, 'bookings'])->name('surat.bookings');
    Route::get('/surat/buat', [SuratController::class, 'create'])->name('surat.create');
    Route::post('/surat', [SuratController::class, 'store'])->name('surat.store');
    Route::get('/surat/booking/buat', [SuratController::class, 'createBooking'])->name('surat.booking.create');
    Route::post('/surat/booking', [SuratController::class, 'book'])->name('surat.booking.store');
    Route::get('/surat/export/excel', [SuratController::class, 'exportExcel'])->name('surat.export.excel');
    Route::get('/surat/export/pdf', [SuratController::class, 'exportPdf'])->name('surat.export.pdf');
    Route::get('/surat/agenda', [SuratController::class, 'agenda'])->name('surat.agenda');
    Route::get('/surat/{surat}', [SuratController::class, 'show'])->name('surat.show');
    Route::get('/surat/{surat}/edit', [SuratController::class, 'edit'])->name('surat.edit');
    Route::put('/surat/{surat}', [SuratController::class, 'update'])->name('surat.update');
    Route::post('/surat/{surat}/lengkapi', [SuratController::class, 'complete'])->name('surat.complete');
    Route::post('/surat/{surat}/lepas', [SuratController::class, 'release'])->name('surat.release');
    Route::post('/surat/{surat}/batal', [SuratController::class, 'cancel'])->name('surat.cancel');
    Route::delete('/surat/{surat}/file', [SuratController::class, 'deleteFile'])->name('surat.file.delete');
    Route::get('/surat/{surat}/file', [SuratController::class, 'preview'])->name('surat.file.preview');
    Route::get('/surat/{surat}/unduh', [SuratController::class, 'download'])->name('surat.file.download');
    Route::delete('/surat/{surat}', [SuratController::class, 'destroy'])->middleware('superadmin')->name('surat.destroy');

    Route::middleware('superadmin')->prefix('master')->name('master.')->group(function (): void {
        Route::get('/pengaturan', [MasterDataController::class, 'settings'])->name('settings');
        Route::put('/pengaturan', [MasterDataController::class, 'saveSettings'])->name('settings.save');
        Route::get('/pengguna', [UserController::class, 'index'])->name('users');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('logs');

        // Route spesifik Hari Libur & Tugas Kadis HARUS di atas wildcard /{type}
        Route::post('/hari-libur', [MasterDataController::class, 'storeHariLibur'])->name('hari-libur.store');
        Route::delete('/hari-libur/{hariLibur}', [MasterDataController::class, 'destroyHariLibur'])->name('hari-libur.destroy');
        Route::post('/tugas-kadis', [MasterDataController::class, 'storeTugasKadis'])->name('tugas-kadis.store');
        Route::delete('/tugas-kadis/{tugasKadis}', [MasterDataController::class, 'destroyTugasKadis'])->name('tugas-kadis.destroy');

        Route::get('/{type}', [MasterDataController::class, 'index'])->name('index');
        Route::post('/{type}', [MasterDataController::class, 'store'])->name('store');
        Route::put('/{type}/{id}', [MasterDataController::class, 'update'])->name('update');
        Route::delete('/{type}/{id}', [MasterDataController::class, 'destroy'])->name('destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';