<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NutrilearnController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLanding'])->name('landing');
Route::view('/docs', 'docs')->name('docs');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/api/news', [AuthController::class, 'news'])->middleware('throttle:60,1')->name('api.news');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->middleware('throttle:20,1')->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->middleware('throttle:20,1')->name('auth.google.callback');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'single.session'])->group(function () {
    Route::get('/menu', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'menu'))->name('home');
    Route::get('/scan', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'scan'));
    Route::get('/chatbot', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'chat'));
    Route::get('/riwayat', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'logs'));
    Route::get('/saran', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'feedback'));
    Route::get('/rekap', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'recap'))->middleware('role:admin,dosen');
    Route::get('/audit', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'memory'))->middleware('role:admin,dosen');
    Route::get('/akun', fn (\Illuminate\Http\Request $r) => app(NutrilearnController::class)->index($r, 'admin'))->middleware('role:admin');

    Route::prefix('api')->group(function () {
        Route::post('/onboarding/complete', [NutrilearnController::class, 'completeOnboarding']);
        Route::post('/profile/tour-status', [NutrilearnController::class, 'updateTourStatus']);
        Route::get('/foods/search', [NutrilearnController::class, 'searchFoods']);
        Route::get('/akg', [NutrilearnController::class, 'listAkg']);
        Route::post('/profile/akg', [NutrilearnController::class, 'updateAkgProfile']);
        Route::get('/profile/anthropometry', [NutrilearnController::class, 'getAnthropometryProfile']);
        Route::post('/profile/anthropometry', [NutrilearnController::class, 'updateAnthropometryProfile']);
        Route::post('/menu/calculate', [NutrilearnController::class, 'calculateMenu']);
        Route::post('/menu/save', [NutrilearnController::class, 'saveMealLog']);
        Route::get('/menu/logs', [NutrilearnController::class, 'listMealLogs']);
        Route::get('/menu/logs/detail', [NutrilearnController::class, 'myLogsDetail']);
        Route::get('/menu/logs/export-xlsx', [NutrilearnController::class, 'exportMyLogsExcel']);
        Route::post('/scan', [NutrilearnController::class, 'scanFood']);
        Route::post('/scan/confirm', [NutrilearnController::class, 'confirmScan']);
        Route::post('/chat', [NutrilearnController::class, 'chat']);
        Route::get('/feedback', [NutrilearnController::class, 'listFeedback']);
        Route::post('/feedback', [NutrilearnController::class, 'storeFeedback'])->middleware('throttle:15,1');
        Route::delete('/feedback/{id}', [NutrilearnController::class, 'deleteFeedback'])->whereNumber('id');

        Route::middleware('role:admin,dosen')->group(function () {
            Route::patch('/feedback/{id}', [NutrilearnController::class, 'updateFeedback'])->whereNumber('id');
            Route::get('/memory', [NutrilearnController::class, 'listMemory']);
            Route::delete('/memory/queue', [NutrilearnController::class, 'clearLearningQueue']);
            Route::delete('/memory/queue/{id}', [NutrilearnController::class, 'deleteQueueItem'])->whereNumber('id');
            Route::delete('/memory/{id}', [NutrilearnController::class, 'deleteMemory'])->whereNumber('id');
            Route::post('/memory/process-now', [NutrilearnController::class, 'runLearningNow']);
            Route::get('/dosen/recap', [NutrilearnController::class, 'dosenRecap']);
            Route::get('/dosen/recap/export-xlsx', [NutrilearnController::class, 'exportDosenRecapExcel']);
            Route::get('/dosen/recap/{studentId}', [NutrilearnController::class, 'dosenRecapDetail'])->whereNumber('studentId');
            Route::get('/dosen/recap/{studentId}/export-xlsx', [NutrilearnController::class, 'exportStudentRecapExcel'])->whereNumber('studentId');
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/admin/users', [NutrilearnController::class, 'adminUsers']);
            Route::post('/admin/users', [NutrilearnController::class, 'createCampusUser']);
            Route::patch('/admin/users/{id}/role', [NutrilearnController::class, 'updateUserRole']);
            Route::delete('/admin/users/{id}', [NutrilearnController::class, 'deleteUser']);
        });
    });
});
