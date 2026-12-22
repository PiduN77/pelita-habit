<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\TodayController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', TodayController::class)->name('dashboard');

    Route::post('habits/reorder', [HabitController::class, 'reorder'])->name('habits.reorder');
    Route::resource('habits', HabitController::class)->whereNumber('habit');
    Route::patch('habits/{habit}/archive', [HabitController::class, 'archive'])->name('habits.archive');
    Route::post('habits/{habit}/toggle', [CheckInController::class, 'toggle'])->name('habits.toggle');
    Route::patch('habits/{habit}/note', [CheckInController::class, 'note'])->name('habits.note');

    Route::resource('activities', ActivityController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('activities/{activity}/toggle', [ActivityController::class, 'toggle'])->name('activities.toggle');

    Route::get('stats', [StatsController::class, 'index'])->name('stats');
    Route::get('review/{year}', [StatsController::class, 'review'])->whereNumber('year')->name('review');
});

require __DIR__.'/settings.php';
