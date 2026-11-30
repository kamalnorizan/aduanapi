<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ComplaintController;
use App\Http\Controllers\Api\V1\ComplaintImageController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::middleware('throttle:api-auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
    });

    Route::get('complaints/{complaint}/images/{image}', [ComplaintImageController::class, 'show'])
        ->middleware('signed')
        ->scopeBindings()
        ->name('complaints.images.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

        Route::apiResource('complaints', ComplaintController::class);

        Route::scopeBindings()->group(function () {
            Route::post('complaints/{complaint}/images', [ComplaintImageController::class, 'store'])->name('complaints.images.store');
            Route::delete('complaints/{complaint}/images/{image}', [ComplaintImageController::class, 'destroy'])->name('complaints.images.destroy');
        });
    });
});
