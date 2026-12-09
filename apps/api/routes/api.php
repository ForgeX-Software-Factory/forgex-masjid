<?php

use App\Modules\AccessControl\Presentation\Http\Controllers\MosqueMemberController;
use App\Modules\Follows\Presentation\Http\Controllers\MosqueFollowController;
use App\Modules\Identity\Presentation\Http\Controllers\MeController;
use App\Modules\Mosques\Presentation\Http\Controllers\AdminMosqueController;
use App\Modules\Mosques\Presentation\Http\Controllers\PublicMosqueController;
use App\Modules\Ramadan\Presentation\Http\Controllers\AdminKhatmahPlanController;
use App\Modules\Ramadan\Presentation\Http\Controllers\AdminSeasonController;
use App\Modules\Ramadan\Presentation\Http\Controllers\PublicRamadanController;
use Illuminate\Support\Facades\Route;

// Public directory: active mosques only.
Route::get('/mosques', [PublicMosqueController::class, 'index']);
Route::get('/mosques/{slug}', [PublicMosqueController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');

// Published Ramadan schedules (archived seasons stay readable as history).
Route::get('/mosques/{slug}/ramadan-seasons', [PublicRamadanController::class, 'seasons'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
Route::get('/mosques/{slug}/ramadan-seasons/{seasonId}/khatmah', [PublicRamadanController::class, 'khatmah'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('seasonId');

Route::middleware('supabase.auth')->group(function (): void {
    Route::get('/me', [MeController::class, 'show']);
    Route::get('/me/mosques', [MosqueFollowController::class, 'index']);

    Route::post('/mosques/{mosque}/follow', [MosqueFollowController::class, 'store'])->whereUuid('mosque');
    Route::delete('/mosques/{mosque}/follow', [MosqueFollowController::class, 'destroy'])->whereUuid('mosque');

    Route::prefix('admin')->group(function (): void {
        Route::get('/mosques', [AdminMosqueController::class, 'index']);
        Route::post('/mosques', [AdminMosqueController::class, 'store']);
        Route::get('/mosques/{mosque}', [AdminMosqueController::class, 'show'])->whereUuid('mosque');
        Route::patch('/mosques/{mosque}', [AdminMosqueController::class, 'update'])->whereUuid('mosque');

        Route::get('/mosques/{mosque}/members', [MosqueMemberController::class, 'index'])->whereUuid('mosque');
        Route::post('/mosques/{mosque}/members', [MosqueMemberController::class, 'store'])->whereUuid('mosque');
        Route::patch('/mosques/{mosque}/members/{membership}', [MosqueMemberController::class, 'update'])
            ->whereUuid(['mosque', 'membership'])
            ->scopeBindings();

        Route::get('/mosques/{mosque}/seasons', [AdminSeasonController::class, 'index'])->whereUuid('mosque');
        Route::post('/mosques/{mosque}/seasons', [AdminSeasonController::class, 'store'])->whereUuid('mosque');
        Route::get('/seasons/{season}', [AdminSeasonController::class, 'show'])->whereUuid('season');
        Route::patch('/seasons/{season}', [AdminSeasonController::class, 'update'])->whereUuid('season');

        Route::post('/seasons/{season}/khatmah-plans', [AdminKhatmahPlanController::class, 'store'])->whereUuid('season');
        Route::get('/khatmah-plans/{plan}', [AdminKhatmahPlanController::class, 'show'])->whereUuid('plan');
        Route::patch('/khatmah-plans/{plan}', [AdminKhatmahPlanController::class, 'update'])->whereUuid('plan');
        Route::put('/khatmah-plans/{plan}/schedule', [AdminKhatmahPlanController::class, 'replaceSchedule'])->whereUuid('plan');
        Route::post('/khatmah-plans/{plan}/publish', [AdminKhatmahPlanController::class, 'publish'])->whereUuid('plan');
        Route::post('/khatmah-plans/{plan}/unpublish', [AdminKhatmahPlanController::class, 'unpublish'])->whereUuid('plan');
    });
});
