<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\ComplaintImageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// DB::listen(function ($event) {
//     dump($event->sql);
// });

Route::get('/home', function () {
    return view('welcome');
});

Route::get('/test', [TestController::class, 'index']);
Route::get('/', [HomeController::class, 'index']);

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::middleware('can:access-admin-panel')->group(function () {
            Route::get('dashboard', DashboardController::class)->name('dashboard');

            Route::resource('categories', CategoryController::class)->except('show');
            Route::resource('complaints', ComplaintController::class);
            Route::scopeBindings()->group(function () {
                Route::post('complaints/{complaint}/images', [ComplaintImageController::class, 'store'])->name('complaints.images.store');
                Route::get('complaints/{complaint}/images/{image}', [ComplaintImageController::class, 'show'])->name('complaints.images.show');
                Route::delete('complaints/{complaint}/images/{image}', [ComplaintImageController::class, 'destroy'])->name('complaints.images.destroy');
            });

            Route::put('users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password.update');
            Route::patch('users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
            Route::resource('users', UserController::class);
        });
    });
});
