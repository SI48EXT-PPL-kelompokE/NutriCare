<?php

use App\Http\Controllers\JadwalPosyanduController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\SuratRujukanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Paket 4: Operasional & Rujukan Routes (Syifa)
|--------------------------------------------------------------------------
*/

// Endpoint publik verifikasi QR surat rujukan
Route::get('verifikasi-rujukan/{code}', [SuratRujukanController::class, 'verify'])->name('rujukan.verify');

Route::middleware('auth:web')->prefix('operasional')->group(function () {
    // PBI 11: Jadwal Posyandu
    Route::get('jadwal/feed', [JadwalPosyanduController::class, 'index'])
        ->middleware('can:viewAny,App\Models\JadwalPosyandu')
        ->name('jadwal.feed');
    Route::patch('jadwal/{jadwal}/cancel', [JadwalPosyanduController::class, 'cancel'])
        ->middleware('can:delete,jadwal')
        ->name('jadwal.cancel');
    Route::resource('jadwal', JadwalPosyanduController::class)
        ->middlewareFor('index', 'can:viewAny,App\Models\JadwalPosyandu')
        ->middlewareFor(['create', 'store'], 'can:create,App\Models\JadwalPosyandu')
        ->middlewareFor('show', 'can:view,jadwal')
        ->middlewareFor(['edit', 'update'], 'can:update,jadwal')
        ->middlewareFor('destroy', 'can:delete,jadwal');

    // PBI 12: Presensi Posyandu via QR
    Route::get('presensi', [PresensiController::class, 'index'])
        ->middleware('can:viewAny,App\Models\Presensi')
        ->name('presensi.index');
    Route::post('presensi/check-in', [PresensiController::class, 'checkIn'])
        ->middleware('can:create,App\Models\Presensi')
        ->name('presensi.check-in');
    Route::patch('presensi/{presensi}', [PresensiController::class, 'update'])
        ->middleware('can:update,presensi')
        ->name('presensi.update');
    Route::delete('presensi/{presensi}', [PresensiController::class, 'destroy'])
        ->middleware('can:delete,presensi')
        ->name('presensi.destroy');

    // PBI 13: Reservasi & Reschedule Posyandu
    Route::patch('reservasi/{reservasi}/reschedule', [ReservasiController::class, 'reschedule'])
        ->middleware('can:update,reservasi')
        ->name('reservasi.reschedule');
    Route::patch('reservasi/{reservasi}/cancel', [ReservasiController::class, 'cancel'])
        ->middleware('can:delete,reservasi')
        ->name('reservasi.cancel');
    Route::resource('reservasi', ReservasiController::class)
        ->middlewareFor('index', 'can:viewAny,App\Models\Reservasi')
        ->middlewareFor(['create', 'store'], 'can:create,App\Models\Reservasi')
        ->middlewareFor('show', 'can:view,reservasi')
        ->middlewareFor(['edit', 'update'], 'can:update,reservasi')
        ->middlewareFor('destroy', 'can:delete,reservasi');

    // PBI 14: Surat Rujukan & Rekomendasi KMS
    Route::get('rujukan/{rujukan}/pdf', [SuratRujukanController::class, 'pdf'])
        ->middleware('can:view,rujukan')
        ->name('rujukan.pdf');
    Route::resource('rujukan', SuratRujukanController::class)
        ->middlewareFor('index', 'can:viewAny,App\Models\SuratRujukan')
        ->middlewareFor(['create', 'store'], 'can:create,App\Models\SuratRujukan')
        ->middlewareFor('show', 'can:view,rujukan')
        ->middlewareFor(['edit', 'update'], 'can:update,rujukan')
        ->middlewareFor('destroy', 'can:delete,rujukan');
});
