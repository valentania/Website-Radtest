<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StressTestController;
use App\Http\Controllers\StressTestDeleteController;
use App\Http\Controllers\StressTestRunController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [StressTestController::class, 'index'])
        ->name('dashboard');

    Route::get('/history', [StressTestController::class, 'history'])
        ->name('history');

    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports');

    // "create" harus di atas {stressTest}, supaya tidak dianggap ID
    Route::get('/stress-tests/create', [StressTestController::class, 'create'])
        ->name('stress-tests.create');

    Route::post('/stress-tests', [StressTestController::class, 'store'])
        ->name('stress-tests.store');

    Route::get('/stress-tests/{stressTest}', [StressTestController::class, 'show'])
        ->whereNumber('stressTest')
        ->name('stress-tests.show');

    Route::post('/stress-tests/{stressTest}/run', [StressTestRunController::class, 'run'])
        ->whereNumber('stressTest')
        ->name('stress-tests.run');

    Route::post('/stress-tests/{stressTest}/stop', [StressTestRunController::class, 'stop'])
        ->whereNumber('stressTest')
        ->name('stress-tests.stop');

    Route::delete('/stress-tests/{stressTest}', [StressTestDeleteController::class, 'destroy'])
        ->whereNumber('stressTest')
        ->name('stress-tests.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('/settings', [App\Http\Controllers\SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/settings/notifications', [App\Http\Controllers\NotificationSettingsController::class, 'show'])->name('settings.notifications');
    Route::put('/settings/notifications', [App\Http\Controllers\NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
});

Route::middleware('auth')->group(function () {
    Route::view('/settings/password', 'settings.password')->name('settings.password');
});

Route::middleware('auth')->group(function () {
    Route::get('/settings/general', [App\Http\Controllers\GeneralSettingsController::class, 'show'])->name('settings.general');
    Route::put('/settings/general', [App\Http\Controllers\GeneralSettingsController::class, 'update'])->name('settings.general.update');
    Route::post('/settings/general/test-connection', [App\Http\Controllers\GeneralSettingsController::class, 'testConnection'])
        ->middleware('throttle:6,1')
        ->name('settings.general.test');
});

Route::middleware('auth')->group(function () {
    Route::get('/search', [App\Http\Controllers\SearchController::class, 'index'])->name('search');
});

Route::middleware('auth')->group(function () {
    Route::post('/settings/avatar', [App\Http\Controllers\AvatarController::class, 'store'])
        ->middleware('throttle:10,1')->name('settings.avatar');
    Route::delete('/settings/avatar', [App\Http\Controllers\AvatarController::class, 'destroy'])->name('settings.avatar.delete');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'open'])
        ->whereNumber('id')->name('notifications.open');
    Route::post('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'readAll'])
        ->name('notifications.readall');
});

Route::middleware('auth')->group(function () {
    Route::get('/stress-tests/{stressTest}/progress', [App\Http\Controllers\ProgressController::class, 'show'])
        ->whereNumber('stressTest')->middleware('throttle:120,1')->name('stress-tests.progress');
});

Route::middleware('auth')->group(function () {
    Route::get('/stress-tests/{stressTest}/export/csv', [App\Http\Controllers\ExportController::class, 'csv'])
        ->whereNumber('stressTest')->middleware('throttle:20,1')->name('stress-tests.export.csv');
});

Route::middleware('auth')->group(function () {
    Route::get('/stress-tests/{stressTest}/export/pdf', [App\Http\Controllers\PdfExportController::class, 'pdf'])
        ->whereNumber('stressTest')->middleware('throttle:10,1')->name('stress-tests.export.pdf');
});

Route::middleware('auth')->group(function () {
    Route::get('/stress-tests/{stressTest}/clone', [App\Http\Controllers\CloneController::class, 'show'])
        ->whereNumber('stressTest')->middleware('throttle:30,1')->name('stress-tests.clone');
    Route::get('/compare', [App\Http\Controllers\CompareController::class, 'index'])->name('compare');
});

Route::middleware('auth')->group(function () {
    Route::post('/stress-tests/{stressTest}/baseline', [App\Http\Controllers\BaselineController::class, 'set'])
        ->whereNumber('stressTest')->middleware('throttle:30,1')->name('stress-tests.baseline');
    Route::delete('/stress-tests/{stressTest}/baseline', [App\Http\Controllers\BaselineController::class, 'clear'])
        ->whereNumber('stressTest')->middleware('throttle:30,1')->name('stress-tests.baseline.clear');
});

Route::middleware('auth')->group(function () {
    Route::get('/worker-status', [App\Http\Controllers\WorkerStatusController::class, 'show'])
        ->middleware('throttle:60,1')->name('worker.status');
});

Route::middleware('auth')->group(function () {
    Route::get('/stress-tests/{stressTest}/export/json', [App\Http\Controllers\JsonExportController::class, 'json'])
        ->whereNumber('stressTest')->middleware('throttle:20,1')->name('stress-tests.export.json');
});

Route::middleware('auth')->group(function () {
    Route::get('/resource-status', [App\Http\Controllers\ResourceController::class, 'show'])
        ->middleware('throttle:60,1')->name('resource.status');
});

Route::middleware('auth')->group(function () {
    Route::get('/environments', [App\Http\Controllers\EnvironmentController::class, 'index'])->name('environments');
    Route::post('/environments', [App\Http\Controllers\EnvironmentController::class, 'store'])
        ->middleware('throttle:20,1')->name('environments.store');
    Route::delete('/environments/{id}', [App\Http\Controllers\EnvironmentController::class, 'destroy'])
        ->whereNumber('id')->name('environments.destroy');
});
