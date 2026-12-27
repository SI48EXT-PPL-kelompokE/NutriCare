<?php

use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BalitaViewController;
use App\Http\Controllers\DistribusiPmtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrafikPertumbuhanController;
use App\Http\Controllers\ImunisasiController;
use App\Http\Controllers\JadwalImunisasiController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\KartuImunisasiController;
use App\Http\Controllers\OrangTuaViewController;
use App\Http\Controllers\PaketPmtController;
use App\Http\Controllers\PemberianVitaminController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\PengukuranKmsController;
use App\Http\Controllers\SesiKonselingController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\PermissionMatrixController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\StokGudangController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'landing'])->name('home');
Route::get('login', [SessionController::class, 'create'])->name('login');
Route::post('login', [SessionController::class, 'store'])->name('login.store');
Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:web')->name('logout');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth:web', "can:access-module,'dashboard','view'"])
    ->name('dashboard');
Route::get('dashboard/export/pdf', [DashboardController::class, 'exportPdf'])
    ->middleware(['auth:web', "can:access-module,'laporan','create'"])
    ->name('dashboard.export.pdf');
Route::get('dashboard/export/excel', [DashboardController::class, 'exportExcel'])
    ->middleware(['auth:web', "can:access-module,'laporan','create'"])
    ->name('dashboard.export.excel');

Route::prefix('pengaturan')->name('settings.')->middleware(['auth:web', 'can:manage-settings'])->group(function () {
    Route::resource('akun', AccountController::class)->names('accounts')->parameters(['akun' => 'account'])
        ->middlewareFor(['index', 'show'], "can:access-module,'akun','view'")
        ->middlewareFor(['create', 'store'], "can:access-module,'akun','create'")
        ->middlewareFor(['edit', 'update'], "can:access-module,'akun','edit'")
        ->middlewareFor('destroy', "can:access-module,'akun','delete'");
    Route::resource('role', RoleController::class)->names('roles')->except('show')
        ->middlewareFor('index', "can:access-module,'role','view'")
        ->middlewareFor(['create', 'store'], "can:access-module,'role','create'")
        ->middlewareFor(['edit', 'update'], "can:access-module,'role','edit'")
        ->middlewareFor('destroy', "can:access-module,'role','delete'");
    Route::get('hak-akses', [PermissionMatrixController::class, 'index'])
        ->middleware("can:access-module,'hak_akses','view'")->name('permissions.index');
    Route::put('hak-akses', [PermissionMatrixController::class, 'update'])
        ->middleware("can:access-module,'hak_akses','edit'")->name('permissions.update');
});

// Modul Edukasi & Layanan Warga - PBI 15 & 17
Route::prefix('edukasi')->name('edukasi.')->group(function () {
    Route::get('artikel/baca/{slug}', [ArtikelController::class, 'baca'])->name('artikel.baca');
    Route::middleware('auth:web')->group(function () {
        Route::get('artikel/export', [ArtikelController::class, 'export'])
            ->middleware("can:access-module,'laporan','create'")->name('artikel.export');
        Route::resource('artikel', ArtikelController::class)
            ->middlewareFor(['index', 'show'], "can:access-module,'artikel','view'")
            ->middlewareFor(['create', 'store'], "can:access-module,'artikel','create'")
            ->middlewareFor(['edit', 'update'], "can:access-module,'artikel','edit'")
            ->middlewareFor('destroy', "can:access-module,'artikel','delete'");

        Route::get('pengaduan/export', [PengaduanController::class, 'export'])
            ->middleware("can:access-module,'laporan','create'")->name('pengaduan.export');
        Route::patch('pengaduan/{pengaduan}/tanggapi', [PengaduanController::class, 'tanggapi'])
            ->middleware("can:access-module,'pengaduan','edit'")->name('pengaduan.tanggapi');
        Route::get('pengaduan', [PengaduanController::class, 'index'])
            ->middleware('can:access-pengaduan-portal')->name('pengaduan.index');
        Route::get('pengaduan/create', [PengaduanController::class, 'create'])
            ->middleware("can:access-module,'pengaduan','create'")->name('pengaduan.create');
        Route::post('pengaduan', [PengaduanController::class, 'store'])
            ->middleware("can:access-module,'pengaduan','create'")->name('pengaduan.store');
        Route::get('pengaduan/{pengaduan}/edit', [PengaduanController::class, 'edit'])
            ->middleware("can:access-module,'pengaduan','create'")->name('pengaduan.edit');
        Route::put('pengaduan/{pengaduan}', [PengaduanController::class, 'update'])
            ->middleware("can:access-module,'pengaduan','create'")->name('pengaduan.update');
        Route::delete('pengaduan/{pengaduan}', [PengaduanController::class, 'destroy'])
            ->middleware('can:delete-pengaduan')->name('pengaduan.destroy');
        Route::get('pengaduan/{pengaduan}', [PengaduanController::class, 'show'])
            ->middleware('can:access-pengaduan-portal')->name('pengaduan.show');
    });
});

// Modul Layanan Warga - PBI 16: Konseling Gizi Balita
Route::middleware('auth:web')->group(function () {
    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    Route::middleware("can:access-module,'konseling','edit'")->group(function () {
        Route::get('konseling/cek-ketersediaan', [SesiKonselingController::class, 'cekKetersediaan'])->name('konseling.cek-ketersediaan');
        Route::patch('konseling/{konseling}/jadwalkan', [SesiKonselingController::class, 'jadwalkan'])->name('konseling.jadwalkan');
        Route::patch('konseling/{konseling}/selesai', [SesiKonselingController::class, 'selesai'])->name('konseling.selesai');
    });
    Route::get('konseling', [SesiKonselingController::class, 'index'])
        ->middleware('can:access-konseling-portal')->name('konseling.index');
    Route::get('konseling/create', [SesiKonselingController::class, 'create'])
        ->middleware("can:access-module,'konseling','create'")->name('konseling.create');
    Route::post('konseling', [SesiKonselingController::class, 'store'])
        ->middleware("can:access-module,'konseling','create'")->name('konseling.store');
    Route::get('konseling/{konseling}/edit', [SesiKonselingController::class, 'edit'])
        ->middleware("can:access-module,'konseling','edit'")->name('konseling.edit');
    Route::put('konseling/{konseling}', [SesiKonselingController::class, 'update'])
        ->middleware("can:access-module,'konseling','edit'")->name('konseling.update');
    Route::delete('konseling/{konseling}', [SesiKonselingController::class, 'destroy'])
        ->middleware("can:access-module,'konseling','delete'")->name('konseling.destroy');
    Route::get('konseling/{konseling}', [SesiKonselingController::class, 'show'])
        ->middleware('can:access-konseling-portal')->name('konseling.show');
});

// Modul Logistik PMT - PBI 8 (Master Paket PMT), PBI 9 (Stok Gudang), & PBI 10 (Distribusi PMT)
Route::prefix('pmt')->name('pmt.')->middleware('auth:web')->group(function () {
    Route::post('paket/calculate-preview', [PaketPmtController::class, 'calculatePreview'])
        ->middleware("can:access-module,'paket_pmt','view'")->name('paket.calculate-preview');
    Route::patch('paket/{paket}/toggle-status', [PaketPmtController::class, 'toggleStatus'])
        ->middleware("can:access-module,'paket_pmt','edit'")->name('paket.toggle-status');
    Route::resource('paket', PaketPmtController::class)
        ->middlewareFor(['index', 'show'], "can:access-module,'paket_pmt','view'")
        ->middlewareFor(['create', 'store'], "can:access-module,'paket_pmt','create'")
        ->middlewareFor(['edit', 'update'], "can:access-module,'paket_pmt','edit'")
        ->middlewareFor('destroy', "can:access-module,'paket_pmt','delete'");

    // PBI 9: Stok Gudang (KF-27, KF-28, KF-29, KF-30, KF-31)
    Route::post('stok/keluarkan-fefo', [StokGudangController::class, 'keluarkanFefo'])
        ->middleware("can:access-module,'stok_gudang','edit'")->name('stok.keluarkan-fefo');
    Route::post('stok/preview-fefo', [StokGudangController::class, 'previewFefo'])
        ->middleware("can:access-module,'stok_gudang','view'")->name('stok.preview-fefo');
    Route::get('stok/scan-batch', [StokGudangController::class, 'scanBatch'])
        ->middleware("can:access-module,'stok_gudang','view'")->name('stok.scan-batch');
    Route::resource('stok', StokGudangController::class)->except(['create', 'show', 'edit'])
        ->parameters(['stok' => 'stok'])
        ->middlewareFor('index', "can:access-module,'stok_gudang','view'")
        ->middlewareFor('store', "can:access-module,'stok_gudang','create'")
        ->middlewareFor('update', "can:access-module,'stok_gudang','edit'")
        ->middlewareFor('destroy', "can:access-module,'stok_gudang','delete'");

    // PBI 10: Distribusi / Penyaluran PMT (KF-32, KF-33, KF-34)
    Route::get('distribusi/scan-balita', [DistribusiPmtController::class, 'scanBalita'])
        ->middleware("can:access-module,'distribusi_pmt','view'")->name('distribusi.scan-balita');
    Route::post('distribusi/preview-stock', [DistribusiPmtController::class, 'previewStock'])
        ->middleware("can:access-module,'distribusi_pmt','view'")->name('distribusi.preview-stock');
    Route::get('distribusi/{distribusi}/bast-pdf', [DistribusiPmtController::class, 'bastPdf'])
        ->middleware("can:access-module,'distribusi_pmt','view'")->name('distribusi.bast-pdf');
    Route::patch('distribusi/{distribusi}/signature', [DistribusiPmtController::class, 'saveSignature'])
        ->middleware("can:access-module,'distribusi_pmt','edit'")->name('distribusi.signature');
    Route::resource('distribusi', DistribusiPmtController::class)->except(['create', 'edit'])
        ->parameters(['distribusi' => 'distribusi'])
        ->middlewareFor(['index', 'show'], "can:access-module,'distribusi_pmt','view'")
        ->middlewareFor('store', "can:access-module,'distribusi_pmt','create'")
        ->middlewareFor('update', "can:access-module,'distribusi_pmt','edit'")
        ->middlewareFor('destroy', "can:access-module,'distribusi_pmt','delete'");
});

Route::middleware('auth:web')->group(function () {
    Route::resource('kms', PengukuranKmsController::class)
        ->parameters(['kms' => 'kms'])
        ->middlewareFor(['index', 'show'], ["can:access-module,'kms','view'", 'can:view-clinical-records'])
        ->middlewareFor(['create', 'store'], "can:access-module,'kms','create'")
        ->middlewareFor(['edit', 'update'], "can:access-module,'kms','edit'")
        ->middlewareFor('destroy', "can:access-module,'kms','delete'");

    Route::resource('imunisasi', ImunisasiController::class)
        ->parameters(['imunisasi' => 'imunisasi'])
        ->middlewareFor(['index', 'show'], "can:access-module,'imunisasi','view'")
        ->middlewareFor(['create', 'store'], "can:access-module,'imunisasi','create'")
        ->middlewareFor(['edit', 'update'], "can:access-module,'imunisasi','edit'")
        ->middlewareFor('destroy', "can:access-module,'imunisasi','delete'");

    Route::resource('vitamin', PemberianVitaminController::class)
        ->middlewareFor(['index', 'show'], "can:access-vitamin,'view'")
        ->middlewareFor(['create', 'store'], "can:access-vitamin,'create'")
        ->middlewareFor(['edit', 'update'], "can:access-vitamin,'edit'")
        ->middlewareFor('destroy', "can:access-vitamin,'delete'");

    Route::get('balita/{balita}/jadwal-imunisasi', [JadwalImunisasiController::class, 'show'])
        ->middleware('can:lihatJadwal,balita')
        ->name('balita.jadwal-imunisasi');
    Route::get('balita/{balita}/kartu-imunisasi', [KartuImunisasiController::class, 'show'])
        ->middleware('can:lihatJadwal,balita')
        ->name('balita.kartu-imunisasi');

    // KF-16: Grafik pertumbuhan balita (Chart.js)
    Route::get('kms-anak-saya', [GrafikPertumbuhanController::class, 'anakSaya'])
        ->middleware('can:access-kms-anak-saya')
        ->name('kms.anak-saya');
    Route::get('balita/{balita}/pertumbuhan', [GrafikPertumbuhanController::class, 'show'])
        ->middleware('can:lihatPertumbuhan,balita')
        ->name('balita.pertumbuhan');
});

// Modul Kependudukan - Data Balita & Orang Tua (branch adhani)
Route::prefix('kependudukan')->name('kependudukan.')->middleware('auth:web')->group(function () {
    Route::middleware("can:access-module,'balita','view'")->group(function () {
        Route::get('balita', [BalitaViewController::class, 'index'])->name('balita.index');
        Route::get('balita/{balita}', [BalitaViewController::class, 'show'])->name('balita.show');
        Route::middleware('can:view-balita-identity')->group(function () {
            Route::get('balita/{balita}/qr', [BalitaViewController::class, 'qr'])->name('balita.qr');
            Route::get('balita/{balita}/kartu-identitas', [BalitaViewController::class, 'identityCard'])->name('balita.identity-card');
        });
    });
    Route::get('orang-tua', [OrangTuaViewController::class, 'index'])
        ->middleware("can:access-module,'orang_tua','view'")->name('orang-tua.index');
});

// Legacy redirect
Route::redirect('/orang-tua', '/kependudukan/orang-tua');
Route::redirect('/balita', '/kependudukan/balita');

// Modul Operasional & Rujukan - Paket 4 (Syifa)
require __DIR__ . '/paket4.php';
