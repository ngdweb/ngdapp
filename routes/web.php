<?php

use App\Http\Controllers\ApiDocController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Ngd001FrameCategoryController;
use App\Http\Controllers\Ngd001FrameController;
use App\Http\Controllers\Ngd001MilestoneFrameController;
use App\Http\Controllers\Ngd002FrameCategoryController;
use App\Http\Controllers\Ngd002CollageFrameCategoryController;
use App\Http\Controllers\Ngd002CollageFrameController;
use App\Http\Controllers\Ngd002FrameController;
use App\Http\Controllers\Ngd002GreetingController;
use App\Http\Controllers\Ngd002VideoTemplateCategoryController;
use App\Http\Controllers\Ngd002VideoTemplateController;
use App\Http\Controllers\SecureMediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest (login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Secure media stream (token-addressed; no real /upload path in the page)
|--------------------------------------------------------------------------
| Kept outside the protect.media group so it is never rewritten itself.
*/
Route::middleware('auth')->get('/secure-media', [SecureMediaController::class, 'stream'])->name('secure.media');

/*
|--------------------------------------------------------------------------
| Admin panel (auth-protected)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'app.context', 'protect.media'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // App management + switcher (super-admin). The gate is enforced in the controller.
    Route::post('/switch-app', [AppController::class, 'switch'])->name('apps.switch');
    Route::prefix('apps')->name('apps.')->group(function () {
        Route::get('/', [AppController::class, 'index'])->name('index');
        Route::post('/', [AppController::class, 'store'])->name('store');
        Route::delete('/{id}', [AppController::class, 'destroy'])->name('destroy');
    });

    // Frame Categories
    Route::prefix('frame-categories')->name('frame-categories.')->middleware('app.module:ngd001')->group(function () {
        Route::get('/', [Ngd001FrameCategoryController::class, 'index'])->name('index');
        Route::post('/order', [Ngd001FrameCategoryController::class, 'updateOrder'])->name('order');
        Route::post('/', [Ngd001FrameCategoryController::class, 'store'])->name('store');
        Route::put('/{id}', [Ngd001FrameCategoryController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd001FrameCategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [Ngd001FrameCategoryController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Frames (the "frame builder")
    Route::prefix('frames')->name('frames.')->middleware('app.module:ngd001')->group(function () {
        Route::get('/', [Ngd001FrameController::class, 'index'])->name('index');
        Route::get('/create', [Ngd001FrameController::class, 'create'])->name('create');
        Route::post('/', [Ngd001FrameController::class, 'store'])->name('store');
        Route::post('/order', [Ngd001FrameController::class, 'updateOrder'])->name('order');
        Route::get('/category/{id}/frames', [Ngd001FrameController::class, 'categoryFrames'])->name('category-frames');
        Route::get('/{id}/edit', [Ngd001FrameController::class, 'edit'])->name('edit');
        Route::put('/{id}', [Ngd001FrameController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd001FrameController::class, 'destroy'])->name('destroy');
    });

    // Milestone Frames (gender + month)
    Route::prefix('milestone-frames')->name('milestone-frames.')->middleware('app.module:ngd001')->group(function () {
        Route::get('/', [Ngd001MilestoneFrameController::class, 'index'])->name('index');
        Route::get('/create', [Ngd001MilestoneFrameController::class, 'create'])->name('create');
        Route::post('/', [Ngd001MilestoneFrameController::class, 'store'])->name('store');
        Route::post('/order', [Ngd001MilestoneFrameController::class, 'updateOrder'])->name('order');
        Route::get('/{id}/frames', [Ngd001MilestoneFrameController::class, 'recordFrames'])->name('frames');
        Route::get('/{id}/edit', [Ngd001MilestoneFrameController::class, 'edit'])->name('edit');
        Route::put('/{id}', [Ngd001MilestoneFrameController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd001MilestoneFrameController::class, 'destroy'])->name('destroy');
    });

    /*
    |----------------------------------------------------------------------
    | NGD002 Module
    |----------------------------------------------------------------------
    */
    // NGD002 Frame Categories
    Route::prefix('ngd002/frame-categories')->name('ngd002.frame-categories.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002FrameCategoryController::class, 'index'])->name('index');
        Route::post('/order', [Ngd002FrameCategoryController::class, 'updateOrder'])->name('order');
        Route::post('/', [Ngd002FrameCategoryController::class, 'store'])->name('store');
        Route::put('/{id}', [Ngd002FrameCategoryController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002FrameCategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [Ngd002FrameCategoryController::class, 'toggleStatus'])->name('toggle-status');
    });

    // NGD002 Frames
    Route::prefix('ngd002/frames')->name('ngd002.frames.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002FrameController::class, 'index'])->name('index');
        Route::get('/create', [Ngd002FrameController::class, 'create'])->name('create');
        Route::post('/', [Ngd002FrameController::class, 'store'])->name('store');
        Route::post('/order', [Ngd002FrameController::class, 'updateOrder'])->name('order');
        Route::get('/category/{id}/frames', [Ngd002FrameController::class, 'categoryFrames'])->name('category-frames');
        Route::get('/{id}/edit', [Ngd002FrameController::class, 'edit'])->name('edit');
        Route::put('/{id}', [Ngd002FrameController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002FrameController::class, 'destroy'])->name('destroy');
    });

    // NGD002 Collage Frame Categories
    Route::prefix('ngd002/collage-frame-categories')->name('ngd002.collage-frame-categories.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002CollageFrameCategoryController::class, 'index'])->name('index');
        Route::post('/order', [Ngd002CollageFrameCategoryController::class, 'updateOrder'])->name('order');
        Route::post('/', [Ngd002CollageFrameCategoryController::class, 'store'])->name('store');
        Route::put('/{id}', [Ngd002CollageFrameCategoryController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002CollageFrameCategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [Ngd002CollageFrameCategoryController::class, 'toggleStatus'])->name('toggle-status');
    });

    // NGD002 Collage Frames
    Route::prefix('ngd002/collage-frames')->name('ngd002.collage-frames.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002CollageFrameController::class, 'index'])->name('index');
        Route::get('/create', [Ngd002CollageFrameController::class, 'create'])->name('create');
        Route::post('/', [Ngd002CollageFrameController::class, 'store'])->name('store');
        Route::post('/order', [Ngd002CollageFrameController::class, 'updateOrder'])->name('order');
        Route::get('/category/{id}/frames', [Ngd002CollageFrameController::class, 'categoryFrames'])->name('category-frames');
        Route::get('/{id}/edit', [Ngd002CollageFrameController::class, 'edit'])->name('edit');
        Route::put('/{id}', [Ngd002CollageFrameController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002CollageFrameController::class, 'destroy'])->name('destroy');
    });

    // NGD002 Greetings (flat webp gallery)
    Route::prefix('ngd002/greetings')->name('ngd002.greetings.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002GreetingController::class, 'index'])->name('index');
        Route::post('/', [Ngd002GreetingController::class, 'store'])->name('store');
        Route::post('/order', [Ngd002GreetingController::class, 'updateOrder'])->name('order');
        Route::post('/{id}', [Ngd002GreetingController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-status', [Ngd002GreetingController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{id}', [Ngd002GreetingController::class, 'destroy'])->name('destroy');
    });

    // NGD002 Video Template Categories
    Route::prefix('ngd002/video-template-categories')->name('ngd002.video-template-categories.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002VideoTemplateCategoryController::class, 'index'])->name('index');
        Route::post('/order', [Ngd002VideoTemplateCategoryController::class, 'updateOrder'])->name('order');
        Route::post('/', [Ngd002VideoTemplateCategoryController::class, 'store'])->name('store');
        Route::put('/{id}', [Ngd002VideoTemplateCategoryController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002VideoTemplateCategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [Ngd002VideoTemplateCategoryController::class, 'toggleStatus'])->name('toggle-status');
    });

    // NGD002 Video Templates (flat: zip, thumbnail, paid, preview_video)
    Route::prefix('ngd002/video-templates')->name('ngd002.video-templates.')->middleware('app.module:ngd002')->group(function () {
        Route::get('/', [Ngd002VideoTemplateController::class, 'index'])->name('index');
        Route::post('/', [Ngd002VideoTemplateController::class, 'store'])->name('store');
        Route::post('/order', [Ngd002VideoTemplateController::class, 'updateOrder'])->name('order');
        Route::put('/{id}', [Ngd002VideoTemplateController::class, 'update'])->name('update');
        Route::delete('/{id}', [Ngd002VideoTemplateController::class, 'destroy'])->name('destroy');
    });

    // API documentation
    Route::get('/api-url', [ApiDocController::class, 'index'])->name('api-docs');
});
