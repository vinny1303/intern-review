<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InternController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MatrixController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/matrix', MatrixController::class)->name('matrix');
    Route::get('/interns/create', [InternController::class, 'create'])->name('interns.create');
    Route::post('/interns', [InternController::class, 'store'])->name('interns.store');

    Route::prefix('/interns/{intern}/evaluation')->name('interns.evaluation.')->controller(EvaluationController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/calibration', 'editCalibration')->name('calibration');
        Route::put('/calibration', 'updateCalibration')->name('calibration.update');
        Route::get('/observations', 'editObservations')->name('observations');
        Route::put('/observations', 'updateObservations')->name('observations.update');
        Route::get('/scores', 'editScores')->name('scores');
        Route::put('/scores', 'updateScores')->name('scores.update');
        Route::get('/decision', 'editDecision')->name('decision');
        Route::put('/decision', 'updateDecision')->name('decision.update');
    });
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
