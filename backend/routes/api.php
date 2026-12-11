<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\GuardianController;
use App\Http\Controllers\PostDeployController;
use Illuminate\Support\Facades\Route;

// Called by deploy/wasmer/build.sh once a Wasmer deploy is live, with that deploy's one-time POST_DEPLOY_TOKEN.
// No rate limit: it would need the cache table, which a brand-new database only gets from this call's migration,
// and a 64-character random token can't be guessed anyway.
Route::post('/post-deploy', PostDeployController::class)->name('post-deploy');

Route::prefix('/v1')->group(function () {
    Route::post('/guardian/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'guardian', 'verified'])->group(function () {
        Route::post('/guardian/logout', [AuthController::class, 'logout']);
        Route::put('/guardian/password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');
        Route::get('/guardian/profile', [GuardianController::class, 'profile']);
        Route::get('/guardian/contacts', [GuardianController::class, 'contacts']);
        Route::get('/guardian/children', [GuardianController::class, 'children']);
        Route::get('/guardian/children/{id}', [GuardianController::class, 'showChild']);
        Route::get('/guardian/children/{id}/dashboard', [GuardianController::class, 'dashboard'])
            ->whereNumber('id');
        Route::get('/guardian/children/{id}/photo', [GuardianController::class, 'photo'])
            ->whereNumber('id');
        Route::get('/guardian/children/{id}/insights', [GuardianController::class, 'insights'])
            ->whereNumber('id');
        Route::get('/guardian/children/{id}/domains/{domain}', [GuardianController::class, 'domain'])
            ->whereNumber('id')
            ->whereIn('domain', array_keys(GuardianController::DOMAIN_LABELS));
    });

});
