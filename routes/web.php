<?php

use App\Http\Controllers\AhpController;
use App\Http\Controllers\ArasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KloterController;
use App\Http\Controllers\KriteriaController;
use App\Http\Controllers\OperasiController;
use App\Http\Controllers\PengirimanController;
use App\Http\Controllers\PoskoController;
use App\Http\Controllers\SubKriteriaController;
use Illuminate\Support\Facades\Route;

// Pusat Komando: Dashboard Operasi & Reset Standar SOP
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/reset-semua-parameter', [DashboardController::class, 'resetAll'])->name('parameter.reset-all');
Route::get('/tahap-berikutnya', [DashboardController::class, 'tahapBerikutnya'])->name('tahap-berikutnya');

// Manajemen Operasi / Kejadian Bencana
Route::prefix('operasi')->name('operasi.')->group(function () {
    Route::get('/', [OperasiController::class, 'index'])->name('index');
    Route::get('/tambah', [OperasiController::class, 'create'])->name('create');
    Route::post('/', [OperasiController::class, 'store'])->name('store');
    Route::get('/{operasi}/edit', [OperasiController::class, 'edit'])->name('edit');
    Route::put('/{operasi}', [OperasiController::class, 'update'])->name('update');
    Route::post('/{operasi}/aktifkan', [OperasiController::class, 'switchActive'])->name('switch');
    Route::patch('/{operasi}/tutup', [OperasiController::class, 'close'])->name('close');
    Route::patch('/{operasi}/buka-kembali', [OperasiController::class, 'reopen'])->name('reopen');
    Route::delete('/{operasi}', [OperasiController::class, 'destroy'])->name('destroy');
});

// Tanggap Darurat: Posko & Laporan Kaji Cepat TRC
Route::prefix('posko')->name('posko.')->group(function () {
    Route::get('/', [PoskoController::class, 'index'])->name('index');
    Route::get('/tambah', [PoskoController::class, 'create'])->name('create');
    Route::post('/', [PoskoController::class, 'store'])->name('store');
    Route::get('/template-csv', [PoskoController::class, 'downloadTemplate'])->name('template-csv');
    Route::post('/import-csv', [PoskoController::class, 'importCsv'])->name('import-csv');
    Route::post('/reset-dataset', [PoskoController::class, 'resetDataset'])->name('reset-dataset');
    Route::get('/isi-massal/{kriterium}', [PoskoController::class, 'bulkFillForm'])->name('bulk-fill');
    Route::put('/isi-massal/{kriterium}', [PoskoController::class, 'bulkFillStore'])->name('bulk-fill.store');
    Route::get('/{posko}/edit', [PoskoController::class, 'edit'])->name('edit');
    Route::put('/{posko}', [PoskoController::class, 'update'])->name('update');
    Route::patch('/{posko}/toggle', [PoskoController::class, 'toggleActive'])->name('toggle');
    Route::delete('/{posko}', [PoskoController::class, 'destroy'])->name('destroy');
});

// Tanggap Darurat: Rekomendasi Prioritas Distribusi (ARAS) & Rincian Perhitungan
Route::prefix('aras')->name('aras.')->group(function () {
    Route::get('/', [ArasController::class, 'index'])->name('index');
    Route::get('/export-csv', [ArasController::class, 'exportCsv'])->name('export-csv');
});

// Tanggap Darurat: Eksekusi Pengiriman Logistik, Armada & Surat Perintah Pengiriman (SPP)
Route::prefix('pengiriman')->name('pengiriman.')->group(function () {
    Route::get('/', [PengirimanController::class, 'index'])->name('index');
    Route::get('/buat', [PengirimanController::class, 'create'])->name('create');
    Route::post('/', [PengirimanController::class, 'store'])->name('store');
    Route::get('/{pengiriman}', [PengirimanController::class, 'show'])->name('show');
    Route::patch('/{pengiriman}/terima', [PengirimanController::class, 'konfirmasiTerima'])->name('terima');
    Route::patch('/{pengiriman}/batalkan', [PengirimanController::class, 'batalkan'])->name('batalkan');
});

// Standar SOP: Master Kriteria Penilaian (Dinamis 2-15)
Route::prefix('kriteria')->name('kriteria.')->group(function () {
    Route::get('/', [KriteriaController::class, 'index'])->name('index');
    Route::get('/tambah', [KriteriaController::class, 'create'])->name('create');
    Route::post('/', [KriteriaController::class, 'store'])->name('store');
    Route::get('/{kriterium}/edit', [KriteriaController::class, 'edit'])->name('edit');
    Route::put('/{kriterium}', [KriteriaController::class, 'update'])->name('update');
    Route::patch('/{kriterium}/toggle', [KriteriaController::class, 'toggleActive'])->name('toggle');
    Route::delete('/{kriterium}', [KriteriaController::class, 'destroy'])->name('destroy');
    Route::post('/reset', [KriteriaController::class, 'reset'])->name('reset');
});

// Standar SOP: Pembobotan AHP & Uji Konsistensi
Route::prefix('ahp')->name('ahp.')->group(function () {
    Route::get('/', [AhpController::class, 'index'])->name('index');
    Route::put('/matriks', [AhpController::class, 'updateMatrix'])->name('update-matrix');
    Route::post('/reset', [AhpController::class, 'reset'])->name('reset');
});

// Standar SOP: Parameter Konversi Skala 1-5
Route::prefix('sub-kriteria')->name('sub-kriteria.')->group(function () {
    Route::get('/', [SubKriteriaController::class, 'index'])->name('index');
    Route::get('/tambah', [SubKriteriaController::class, 'create'])->name('create');
    Route::post('/', [SubKriteriaController::class, 'store'])->name('store');
    Route::get('/kriteria/{kriterium}/edit-massal', [SubKriteriaController::class, 'bulkEdit'])->name('bulk-edit');
    Route::put('/kriteria/{kriterium}/edit-massal', [SubKriteriaController::class, 'bulkUpdate'])->name('bulk-update');
    Route::post('/kriteria/{kriterium}/generate-template', [SubKriteriaController::class, 'generateTemplate'])->name('generate-template');
    Route::get('/{subKriterium}/edit', [SubKriteriaController::class, 'edit'])->name('edit');
    Route::put('/{subKriterium}', [SubKriteriaController::class, 'update'])->name('update');
    Route::delete('/{subKriterium}', [SubKriteriaController::class, 'destroy'])->name('destroy');
    Route::post('/reset', [SubKriteriaController::class, 'reset'])->name('reset');
});

// Standar SOP: Klasifikasi Kloter Distribusi & Profil Gudang BNPB
Route::prefix('kloter')->name('kloter.')->group(function () {
    Route::get('/', [KloterController::class, 'index'])->name('index');
    Route::get('/tambah', [KloterController::class, 'create'])->name('create');
    Route::post('/', [KloterController::class, 'store'])->name('store');
    Route::get('/{kloter}/edit', [KloterController::class, 'edit'])->name('edit');
    Route::put('/{kloter}', [KloterController::class, 'update'])->name('update');
    Route::delete('/{kloter}', [KloterController::class, 'destroy'])->name('destroy');
    Route::post('/reset', [KloterController::class, 'resetKloter'])->name('reset');
    Route::put('/pengaturan/simpan', [KloterController::class, 'updatePengaturan'])->name('pengaturan.update');
    Route::post('/pengaturan/reset', [KloterController::class, 'resetPengaturan'])->name('pengaturan.reset');
});
