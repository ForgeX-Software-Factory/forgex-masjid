<?php

use App\Modules\AccessControl\Presentation\Http\Controllers\MosqueMemberController;
use App\Modules\Follows\Presentation\Http\Controllers\MosqueFollowController;
use App\Modules\Identity\Presentation\Http\Controllers\MeController;
use App\Modules\Mosques\Presentation\Http\Controllers\AdminMosqueController;
use App\Modules\Mosques\Presentation\Http\Controllers\PublicMosqueController;
use Illuminate\Support\Facades\Route;

// Public directory: active mosques only.
Route::get('/mosques', [PublicMosqueController::class, 'index']);
Route::get('/mosques/{slug}', [PublicMosqueController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');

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
    });
});
