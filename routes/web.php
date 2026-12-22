<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\NotaDinasController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AkunPegawaiController;
use App\Http\Controllers\PortalPegawaiController;
use App\Http\Controllers\TabelUserController;
use App\Http\Controllers\VerifikasiDokumenController;

Route::get('/', function () {
    return redirect()->route('login');
});

// Autentikasi Pengguna
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// Seluruh halaman & aksi aplikasi wajib autentikasi
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Halaman Utama & Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Manajemen Data Master (Dropdown: Golongan, Jabatan, Unit Kerja, Status, Pendidikan)
    Route::prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::post('/', [MasterDataController::class, 'store'])->name('store');
        Route::put('/{id}', [MasterDataController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterDataController::class, 'destroy'])->name('destroy');
    });

    // Manajemen Data Pegawai (CRUD, Import, Ekspor)
    Route::prefix('pegawai')->name('pegawai.')->group(function () {
        Route::get('/', [PegawaiController::class, 'index'])->name('index');
        Route::post('/', [PegawaiController::class, 'store'])->name('store');
        Route::put('/{id}', [PegawaiController::class, 'update'])->name('update');
        Route::delete('/{id}', [PegawaiController::class, 'destroy'])->name('destroy');
        Route::post('/import', [PegawaiController::class, 'import'])->name('import');
        Route::get('/export', [PegawaiController::class, 'export'])->name('export');
    });

    // Manajemen Tabel User Dinamis (Konfigurasi Tabel Tambahan untuk Pegawai)
    Route::prefix('tabel-user')->name('tabel-user.')->group(function () {
        Route::get('/', [TabelUserController::class, 'index'])->name('index');
        Route::post('/', [TabelUserController::class, 'store'])->name('store');
        Route::put('/{id}', [TabelUserController::class, 'update'])->name('update');
        Route::delete('/{id}', [TabelUserController::class, 'destroy'])->name('destroy');
    });

    // Manajemen Verifikasi Dokumen Admin
    Route::prefix('verifikasi-dokumen')->name('verifikasi-dokumen.')->group(function () {
        Route::get('/', [VerifikasiDokumenController::class, 'index'])->name('index');
        Route::get('/pegawai/{id}', [VerifikasiDokumenController::class, 'show'])->name('show');
        Route::put('/pegawai/{pegawaiId}', [VerifikasiDokumenController::class, 'update'])->name('update');
        Route::post('/{id}/status', [VerifikasiDokumenController::class, 'updateStatus'])->name('update-status');
        Route::delete('/{id}', [VerifikasiDokumenController::class, 'destroy'])->name('destroy');
    });

    // Manajemen Persuratan Admin (Monitoring & Kelola Nota Dinas Seluruh Pegawai)
    Route::prefix('persuratan')->name('persuratan.')->group(function () {
        Route::get('/nota-dinas', [NotaDinasController::class, 'adminIndex'])->name('nota-dinas');
        Route::post('/nota-dinas', [NotaDinasController::class, 'store'])->name('nota-dinas.store');
        Route::put('/nota-dinas/{id}', [NotaDinasController::class, 'update'])->name('nota-dinas.update');
        Route::delete('/nota-dinas/{id}', [NotaDinasController::class, 'destroy'])->name('nota-dinas.destroy');

        // Pengaturan Template Kop Surat PDF (Khusus Admin)
        Route::post('/kop-surat', [NotaDinasController::class, 'uploadKopTemplate'])->name('kop-surat.store');
        Route::delete('/kop-surat', [NotaDinasController::class, 'resetKopTemplate'])->name('kop-surat.destroy');
    });

    // Preview & Generate PDF Surat Tugas (Ukuran F4)
    Route::get('/surat-tugas/preview-kop-pdf', [NotaDinasController::class, 'previewKopPdf'])
        ->name('surat-tugas.preview-kop-pdf');
    Route::post('/surat-tugas/preview-pdf', [NotaDinasController::class, 'previewDraftPdf'])
        ->name('surat-tugas.preview-pdf');
    Route::get('/surat-tugas/{id}/pdf', [NotaDinasController::class, 'showPdf'])
        ->whereNumber('id')
        ->name('surat-tugas.pdf');

    // Manajemen Akun Pegawai (NIP & Login Pegawai)
    Route::prefix('akun-pegawai')->name('akun-pegawai.')->group(function () {
        Route::get('/', [AkunPegawaiController::class, 'index'])->name('index');
        Route::post('/generate-all', [AkunPegawaiController::class, 'generateAll'])->name('generate-all');
        Route::post('/buat/{pegawaiId}', [AkunPegawaiController::class, 'createAccount'])->name('create');
        Route::put('/{userId}', [AkunPegawaiController::class, 'updateAccount'])->name('update');
        Route::post('/{userId}/reset-password', [AkunPegawaiController::class, 'resetPassword'])->name('reset-password');
        Route::delete('/{userId}', [AkunPegawaiController::class, 'destroy'])->name('destroy');
    });

    // Manajemen Akun Pengguna (Admin & Operator Sistem)
    Route::prefix('pengguna')->name('pengguna.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{id}', [UserController::class, 'update'])->name('update');
        Route::delete('/{id}', [UserController::class, 'destroy'])->name('destroy');
    });

    // Portal Pegawai (Khusus Pegawai Login dengan NIP)
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalPegawaiController::class, 'index'])->name('dashboard');
        Route::get('/dokumen', [PortalPegawaiController::class, 'dokumen'])->name('dokumen');
        Route::post('/dokumen', [PortalPegawaiController::class, 'uploadDokumen'])->name('dokumen.upload');
        Route::post('/dokumen/{id}/verifikasi', [PortalPegawaiController::class, 'verifikasiDokumen'])->name('dokumen.verifikasi');
        Route::delete('/dokumen/{id}', [PortalPegawaiController::class, 'destroyDokumen'])->name('dokumen.destroy');
        Route::put('/kontak', [PortalPegawaiController::class, 'updateKontak'])->name('update-kontak');

        // Persuratan: Submenu Nota Dinas & Verifikasi Berjenjang
        Route::get('/nota-dinas', [NotaDinasController::class, 'portalIndex'])->name('nota-dinas');
        Route::post('/nota-dinas', [NotaDinasController::class, 'store'])->name('nota-dinas.store');
        Route::put('/nota-dinas/{id}', [NotaDinasController::class, 'update'])->name('nota-dinas.update');
        Route::delete('/nota-dinas/{id}', [NotaDinasController::class, 'destroy'])->name('nota-dinas.destroy');

        Route::get('/verifikasi-nota-dinas', [NotaDinasController::class, 'verifikasiIndex'])->name('nota-dinas.verifikasi');
        Route::post('/verifikasi-nota-dinas/{id}', [NotaDinasController::class, 'verifikasiProcess'])->name('nota-dinas.verifikasi.process');
    });
});
