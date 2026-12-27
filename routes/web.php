<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptionController;
use App\Http\Controllers\ContentImportController;
use App\Http\Controllers\ContentScheduleController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GoogleCalendarConnectionController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::get('/tiktok/callback', [SocialController::class, 'callback'])
    ->defaults('platform', 'tiktok')->middleware(['auth', RequireWorkspace::class]);
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', fn () => app(AuthController::class)->form('register'))->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/forgot-password', fn () => app(AuthController::class)->form('forgot'))->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', fn () => app(AuthController::class)->form('reset'))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/workspace/create', [WorkspaceController::class, 'create'])->name('workspace.create');
    Route::post('/workspace', [WorkspaceController::class, 'store'])->name('workspace.store');
    Route::post('/workspace/switch', [WorkspaceController::class, 'switch'])->name('workspace.switch');
    Route::middleware(RequireWorkspace::class)->group(function () {
        Route::get('/content-import', [ContentImportController::class, 'index'])->name('content-import.index');
        Route::get('/content-import/template', [ContentImportController::class, 'template'])->name('content-import.template');
        Route::post('/content-import', [ContentImportController::class, 'store'])->middleware('throttle:5,1')->name('content-import.store');
        Route::get('/dashboard', [OverviewController::class, 'dashboard'])->name('dashboard');
        Route::get('/calendar', [OverviewController::class, 'calendar'])->name('calendar');
        Route::post('/calendar/google/connect', [GoogleCalendarConnectionController::class, 'connect'])->name('calendar.google.connect');
        Route::get('/calendar/google/callback', [GoogleCalendarConnectionController::class, 'callback'])->name('calendar.google.callback');
        Route::post('/calendar/schedules', [ContentScheduleController::class, 'store'])->name('calendar.schedules.store');
        Route::put('/calendar/schedules/{schedule}', [ContentScheduleController::class, 'update'])->name('calendar.schedules.update');
        Route::post('/calendar/schedules/{schedule}/sync', [ContentScheduleController::class, 'sync'])->name('calendar.schedules.sync');
        Route::delete('/calendar/schedules/{schedule}', [ContentScheduleController::class, 'destroy'])->name('calendar.schedules.destroy');
        Route::get('/analytics', [OverviewController::class, 'analytics'])->name('analytics');
        Route::get('/members', [WorkspaceController::class, 'members'])->name('members');
        Route::post('/members', [WorkspaceController::class, 'saveMember'])->name('members.save');
        Route::get('/caption', [CaptionController::class, 'index'])->name('caption');
        Route::post('/caption', [CaptionController::class, 'generate'])->middleware('throttle:10,1')->name('caption.generate');
        Route::post('/caption/draft', [CaptionController::class, 'draft'])->name('caption.draft');
        Route::get('/social', [SocialController::class, 'index'])->name('social.index');
        Route::post('/social/{platform}/connect', [SocialController::class, 'connect'])->name('social.connect');
        Route::get('/social/{platform}/callback', [SocialController::class, 'callback'])->name('social.callback');
        Route::delete('/social/{connection}', [SocialController::class, 'disconnect'])->name('social.disconnect');
        Route::post('/sync/{post?}', [SocialController::class, 'sync'])->middleware('throttle:5,1')->name('social.sync');
        Route::get('/export', [ExportController::class, 'index'])->name('export');
        Route::post('/export', [ExportController::class, 'download'])->middleware('throttle:5,1')->name('export.download');
        Route::post('/posts/{post}/duplicate', [RecordController::class, 'duplicate'])->name('posts.duplicate');
        Route::get('/posts/{post}/asset', [RecordController::class, 'asset'])->name('posts.asset');
        Route::post('/posts/{post}/snapshots', [OverviewController::class, 'snapshot'])->name('posts.snapshots');
        Route::post('/ideas/{idea}/vote', [RecordController::class, 'vote'])->name('ideas.vote');
        Route::post('/ideas/{idea}/stage', [RecordController::class, 'stage'])->name('ideas.stage');
        Route::post('/ideas/{idea}/convert', [RecordController::class, 'convert'])->name('ideas.convert');
        Route::prefix('/manage/{module}')->where(['module' => 'branches|posts|ideas|boosters|lives'])->group(function () {
            Route::get('/', [RecordController::class, 'index'])->name('records.index');
            Route::get('/create', [RecordController::class, 'form'])->name('records.create');
            Route::post('/', [RecordController::class, 'save'])->name('records.store');
            Route::get('/{record}/edit', [RecordController::class, 'form'])->name('records.edit');
            Route::put('/{record}', [RecordController::class, 'save'])->name('records.update');
            Route::delete('/{record}', [RecordController::class, 'destroy'])->name('records.destroy');
        });
    });
});
