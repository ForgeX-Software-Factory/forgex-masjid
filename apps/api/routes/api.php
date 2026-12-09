<?php

use App\Modules\Identity\Presentation\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

Route::middleware('supabase.auth')->get('/me', [MeController::class, 'show']);
