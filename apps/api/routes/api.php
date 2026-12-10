<?php

use App\Modules\AccessControl\Presentation\Http\Controllers\MosqueMemberController;
use App\Modules\Announcements\Presentation\Http\Controllers\AdminAnnouncementController;
use App\Modules\Announcements\Presentation\Http\Controllers\PublicAnnouncementController;
use App\Modules\Competitions\Presentation\Http\Controllers\AdminCompetitionController;
use App\Modules\Competitions\Presentation\Http\Controllers\AdminQuestionController;
use App\Modules\Competitions\Presentation\Http\Controllers\ParticipationController;
use App\Modules\Competitions\Presentation\Http\Controllers\PublicCompetitionController;
use App\Modules\Follows\Presentation\Http\Controllers\MosqueFollowController;
use App\Modules\Identity\Presentation\Http\Controllers\MeController;
use App\Modules\Mosques\Presentation\Http\Controllers\AdminMosqueController;
use App\Modules\Mosques\Presentation\Http\Controllers\PublicMosqueController;
use App\Modules\Notifications\Presentation\Http\Controllers\DeviceTokenController;
use App\Modules\Quran\Presentation\Http\Controllers\QuranController;
use App\Modules\Ramadan\Presentation\Http\Controllers\AdminKhatmahPlanController;
use App\Modules\Ramadan\Presentation\Http\Controllers\AdminSeasonController;
use App\Modules\Ramadan\Presentation\Http\Controllers\PublicRamadanController;
use Illuminate\Support\Facades\Route;

// Public directory: active mosques only.
Route::get('/mosques', [PublicMosqueController::class, 'index']);
Route::get('/mosques/{slug}', [PublicMosqueController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');

// Qur'an structure (surah names and ayah counts) for choosing ayah ranges; no ayah text.
Route::get('/quran/surahs', [QuranController::class, 'surahs']);

// Published Ramadan schedules (archived seasons stay readable as history).
Route::get('/mosques/{slug}/ramadan-seasons', [PublicRamadanController::class, 'seasons'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
Route::get('/mosques/{slug}/ramadan-seasons/{seasonId}/khatmah', [PublicRamadanController::class, 'khatmah'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->whereUuid('seasonId');

// Competitions: definitions without answers; answers and leaderboard only after reveal.
Route::get('/mosques/{slug}/competitions', [PublicCompetitionController::class, 'index'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
Route::get('/competitions/{competition}', [PublicCompetitionController::class, 'show'])->whereUuid('competition');
Route::get('/competitions/{competition}/leaderboard', [PublicCompetitionController::class, 'leaderboard'])
    ->whereUuid('competition');

// Announcements: only published ones inside their publication window.
Route::get('/mosques/{slug}/announcements', [PublicAnnouncementController::class, 'index'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
Route::get('/announcements/{announcement}', [PublicAnnouncementController::class, 'show'])->whereUuid('announcement');

Route::middleware('supabase.auth')->group(function (): void {
    // Push tokens of the caller's devices.
    Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens/{deviceToken}', [DeviceTokenController::class, 'destroy'])->whereUuid('deviceToken');

    // Participation: server time, server-side scoring, per-user rate limit.
    Route::post('/competitions/{competition}/attempts', [ParticipationController::class, 'start'])->whereUuid('competition');
    Route::get('/competitions/{competition}/my-result', [ParticipationController::class, 'myResult'])
        ->whereUuid('competition');
    Route::get('/attempts/{attempt}', [ParticipationController::class, 'show'])->whereUuid('attempt');
    Route::put('/attempts/{attempt}/answers', [ParticipationController::class, 'saveAnswers'])->whereUuid('attempt');
    Route::post('/attempts/{attempt}/submit', [ParticipationController::class, 'submit'])->whereUuid('attempt');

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
        Route::post('/khatmah-plans/{plan}/schedule/distribution', [AdminKhatmahPlanController::class, 'proposeDistribution'])->whereUuid('plan');
        Route::post('/khatmah-plans/{plan}/publish', [AdminKhatmahPlanController::class, 'publish'])->whereUuid('plan');
        Route::post('/khatmah-plans/{plan}/unpublish', [AdminKhatmahPlanController::class, 'unpublish'])->whereUuid('plan');

        Route::get('/mosques/{mosque}/competitions', [AdminCompetitionController::class, 'index'])->whereUuid('mosque');
        Route::post('/mosques/{mosque}/competitions', [AdminCompetitionController::class, 'store'])->whereUuid('mosque');
        Route::get('/competitions/{competition}', [AdminCompetitionController::class, 'show'])->whereUuid('competition');
        Route::patch('/competitions/{competition}', [AdminCompetitionController::class, 'update'])->whereUuid('competition');
        Route::get('/competitions/{competition}/results', [AdminCompetitionController::class, 'results'])->whereUuid('competition');
        foreach (['publish' => 'publish', 'unpublish' => 'unpublish', 'close' => 'close', 'publish-results' => 'publishResults', 'archive' => 'archive'] as $action => $method) {
            Route::post("/competitions/{competition}/{$action}", [AdminCompetitionController::class, $method])->whereUuid('competition');
        }

        Route::post('/competitions/{competition}/questions', [AdminQuestionController::class, 'store'])->whereUuid('competition');
        Route::put('/competitions/{competition}/question-order', [AdminQuestionController::class, 'reorder'])->whereUuid('competition');
        Route::patch('/questions/{question}', [AdminQuestionController::class, 'update'])->whereUuid('question');
        Route::delete('/questions/{question}', [AdminQuestionController::class, 'destroy'])->whereUuid('question');

        Route::get('/mosques/{mosque}/announcements', [AdminAnnouncementController::class, 'index'])->whereUuid('mosque');
        Route::post('/mosques/{mosque}/announcements', [AdminAnnouncementController::class, 'store'])->whereUuid('mosque');
        Route::get('/announcements/{announcement}', [AdminAnnouncementController::class, 'show'])->whereUuid('announcement');
        Route::patch('/announcements/{announcement}', [AdminAnnouncementController::class, 'update'])->whereUuid('announcement');
        foreach (['publish', 'unpublish', 'archive'] as $action) {
            Route::post("/announcements/{announcement}/{$action}", [AdminAnnouncementController::class, $action])->whereUuid('announcement');
        }
    });
});
