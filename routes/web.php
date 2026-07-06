<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OpenMatchController; 
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\HasilBalapanController;

// Rute Publik (Akses Tanpa Login)
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
Route::post('/login', [AuthController::class, 'prosesLogin']);
Route::get('/register', [AuthController::class, 'tampilRegister'])->name('register');
Route::post('/register', [AuthController::class, 'prosesRegister']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/midtrans/webhook', [PaymentController::class, 'webhook'])->name('midtrans.webhook');

// Rute Terproteksi (Wajib Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/pembayaran', [PaymentController::class, 'index'])->name('pembayaran.index');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/booking', [BookingController::class, 'index'])->name('booking');
    Route::get('/booking/paket-id', [BookingController::class, 'getPaketId'])->name('booking.paket_id');
    Route::post('/booking', [BookingController::class, 'prosesBooking'])->name('booking.proses');
    
    Route::get('/booking/riwayat', [BookingController::class, 'riwayat'])->name('booking.history');
    Route::get('/booking/detail/{id}', [BookingController::class, 'detail'])->name('booking.detail');
    Route::post('/booking/batalkan/{id}', [BookingController::class, 'batalkan'])->name('booking.cancel');

    Route::get('/open-match', [OpenMatchController::class, 'index'])->name('open-match.index');
    Route::post('/open-match/join', [OpenMatchController::class, 'joinMatch'])->name('open-match.join');
    Route::post('/open-match/leave', [OpenMatchController::class, 'leaveMatch'])->name('open-match.leave');
    
    Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/dashboard/proses/{action}/{id}', [AdminController::class, 'prosesAksi'])->name('admin.dashboard.proses');

    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

    Route::get('/hasil-balapan', [HasilBalapanController::class, 'index'])->name('hasil-balapan.index');
});