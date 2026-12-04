<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::post('/transaksi/{id}/tandai-duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.tandai-duplikat');
    Route::get('/shift', [TransaksiController::class, 'shifts'])->name('shift.index');
    Route::post('/shift/{id}/klarifikasi', [TransaksiController::class, 'klarifikasiShift'])->name('shift.klarifikasi');
    Route::get('/audit', [TransaksiController::class, 'jejakPerubahan'])->name('audit.index');
    Route::post('/pengadaan/penerimaan/{id}/verifikasi', [PengadaanController::class, 'verifikasi'])->name('pengadaan.verifikasi');
    Route::post('/pengadaan/penerimaan/{id}/lunasi', [PengadaanController::class, 'lunasi'])->name('pengadaan.lunasi');
    Route::post('/retur/{id}/proses', [ReturController::class, 'proses'])->name('retur.proses');
});

Route::middleware(['auth', 'role:pemilik,admin_gudang'])->group(function () {
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
    Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
    Route::put('/barang/{kode}', [BarangController::class, 'update'])->name('barang.update');
    Route::patch('/barang/{kode}/toggle', [BarangController::class, 'toggleAktif'])->name('barang.toggle');

    Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
    Route::post('/pengadaan/po', [PengadaanController::class, 'storePo'])->name('pengadaan.po.store');
});

Route::middleware(['auth', 'role:pemilik,admin_gudang,pemasok'])->group(function () {
    Route::post('/pengadaan/penerimaan', [PengadaanController::class, 'storePenerimaan'])->name('pengadaan.penerimaan.store');
});

Route::middleware(['auth', 'role:pemilik,kasir'])->group(function () {
    Route::get('/kasir', [KasirController::class, 'pos'])->name('kasir.pos');
    Route::post('/kasir/buka-shift', [KasirController::class, 'bukaShift'])->name('kasir.buka-shift');
    Route::post('/kasir/transaksi', [KasirController::class, 'simpanTransaksi'])->name('kasir.transaksi.store');
    Route::get('/kasir/struk/{id}', [KasirController::class, 'struk'])->name('kasir.struk');
    Route::post('/kasir/tutup-shift', [KasirController::class, 'tutupShift'])->name('kasir.tutup-shift');

    Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
    Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
});

Route::middleware(['auth', 'role:pemilik,pemasok'])->group(function () {
    Route::get('/pemasok/portal', [PengadaanController::class, 'portalPemasok'])->name('pemasok.portal');
    Route::post('/pemasok/po/{id}/kirim', [PengadaanController::class, 'tandaiKirim'])->name('pemasok.po.kirim');
});
