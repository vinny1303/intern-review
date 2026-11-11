<?php

use App\Http\Controllers\DailyCardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InternController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MatrixController;
use App\Http\Controllers\WeeklyCardController;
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
    Route::get('/interns/{intern}/edit', [InternController::class, 'edit'])->name('interns.edit');
    Route::put('/interns/{intern}', [InternController::class, 'update'])->name('interns.update');

    Route::prefix('/interns/{intern}/evaluation')->name('interns.evaluation.')->controller(EvaluationController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/calibration', 'editCalibration')->name('calibration');
        Route::put('/calibration', 'updateCalibration')->name('calibration.update');
        Route::get('/observations', 'showObservations')->name('observations');
        Route::get('/scores', 'editScores')->name('scores');
        Route::put('/scores', 'updateScores')->name('scores.update');
        Route::get('/decision', 'editDecision')->name('decision');
        Route::put('/decision', 'updateDecision')->name('decision.update');
        Route::put('/submit', 'submit')->name('submit');
        Route::put('/approve', 'approve')->name('approve');
        Route::get('/progress', 'editProgress')->name('progress');
        Route::put('/progress', 'updateProgress')->name('progress.update');
    });

    // Tageskarten der Belegkarte. scopeBindings: Laravel sucht die Karte über Intern::dailyCards, eine fremde Karte gibt 404.
    Route::prefix('/interns/{intern}/evaluation/daily-cards')->name('interns.evaluation.daily-cards.')->controller(DailyCardController::class)->scopeBindings()->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{dailyCard}/edit', 'edit')->name('edit');
        Route::put('/{dailyCard}', 'update')->name('update');
        Route::delete('/{dailyCard}', 'destroy')->name('destroy');
    });

    // Wochenkarten der Belegkarte (ab W3). scopeBindings wie bei den Tageskarten, über Intern::weeklyCards.
    Route::prefix('/interns/{intern}/evaluation/weekly-cards')->name('interns.evaluation.weekly-cards.')->controller(WeeklyCardController::class)->scopeBindings()->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{weeklyCard}/edit', 'edit')->name('edit');
        Route::put('/{weeklyCard}', 'update')->name('update');
        Route::delete('/{weeklyCard}', 'destroy')->name('destroy');
    });

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
