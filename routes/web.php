<?php

use App\Http\Controllers\StressTestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [StressTestController::class, 'index'])
    ->name('dashboard');

Route::get('/history', [StressTestController::class, 'history'])
    ->name('history');

Route::get('/stress-tests/create', [StressTestController::class, 'create'])
    ->name('stress-tests.create');

Route::post('/stress-tests', [StressTestController::class, 'store'])
    ->name('stress-tests.store');

Route::get('/stress-tests/{stressTest}', [StressTestController::class, 'show'])
    ->whereNumber('stressTest')
    ->name('stress-tests.show');

Route::post('/stress-tests/{stressTest}/run', [App\Http\Controllers\StressTestRunController::class, 'run'])
    ->whereNumber('stressTest')
    ->name('stress-tests.run');

Route::post('/stress-tests/{stressTest}/stop', [App\Http\Controllers\StressTestRunController::class, 'stop'])
    ->whereNumber('stressTest')
    ->name('stress-tests.stop');

Route::delete('/stress-tests/{stressTest}', [App\Http\Controllers\StressTestDeleteController::class, 'destroy'])
    ->whereNumber('stressTest')
    ->name('stress-tests.destroy');

Route::get('/reports', [App\Http\Controllers\ReportController::class, 'index'])
    ->name('reports');
