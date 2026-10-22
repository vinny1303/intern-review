<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InternController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/interns/create', [InternController::class, 'create'])->name('interns.create');
    Route::post('/interns', [InternController::class, 'store'])->name('interns.store');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
