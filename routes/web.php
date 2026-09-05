<?php

use Illuminate\Support\Facades\Route;
use App\Models\Content;
use App\Models\ContentBooster;
use App\Models\LiveBooster;
use App\Http\Controllers\AccountPerformanceController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LiveBoosterController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\UserController;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/terms-of-service', function () {
    return view('legal.terms');
})->name('terms');

Route::get('/privacy-policy', function () {
    return view('legal.privacy');
})->name('privacy');

Route::get('/login', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/contents', [ContentController::class, 'index'])->name('contents.index');
    Route::post('/contents', [ContentController::class, 'store'])->name('contents.store');
    Route::patch('/contents/{content}', [ContentController::class, 'update'])->name('contents.update');
    Route::patch('/contents/{content}/fetch-tiktok-stats', [ContentController::class, 'fetchTikTokStats'])->name('contents.fetch-tiktok-stats');
    Route::patch('/contents/{content}/toggle-uploaded', [ContentController::class, 'toggleUploaded'])->name('contents.toggle-uploaded');
    Route::post('/contents/refresh-all-tiktok-stats', [ContentController::class, 'refreshAllTikTokStats'])->name('contents.refresh-all-tiktok');
    Route::delete('/contents/{content}', [ContentController::class, 'destroy'])->name('contents.destroy');
    Route::put('/contents/{content}/booster', [ContentController::class, 'updateBooster'])->name('contents.update-booster');
    Route::patch('/contents/{content}/toggle-uploaded', [ContentController::class, 'toggleUploaded']);
    Route::patch('/contents/{content}/fetch-tiktok-stats', [ContentController::class, 'fetchTikTokStats']);
    Route::post('/contents/refresh-all-tiktok-stats', [ContentController::class, 'refreshAllTikTokStats']);
    Route::patch('/contents/{content}/booster', [ContentController::class, 'updateBooster']);
    Route::resource('live-boosters', LiveBoosterController::class)->except(['show']);

    Route::get('/account-performance', [AccountPerformanceController::class, 'index'])->name('account-performance.index');
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('branches', BranchController::class)->only(['index','store', 'destroy']);
        Route::resource('users', UserController::class);
    });
});

// Auth Routes bawaan Breeze (login, register, logout, dll)
require __DIR__.'/auth.php';