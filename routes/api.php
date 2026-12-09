<?php

use App\Http\Controllers\Api\Ngd001FrameApiController;
use App\Http\Controllers\Api\Ngd001MilestoneFrameApiController;
use App\Http\Controllers\Api\Ngd002CollageFrameApiController;
use App\Http\Controllers\Api\Ngd002FrameApiController;
use App\Http\Controllers\Api\Ngd002GreetingApiController;
use App\Http\Controllers\Api\Ngd002VideoTemplateApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API (per-app, Bearer-token protected)
|--------------------------------------------------------------------------
| Base: /api/{app}/v1/...   e.g. /api/ngd001/v1/getFrameCategories
| Send: Authorization: Bearer <API_TOKEN>
*/

/*
| NGD002 — registered before the {app} wildcard so these literal routes win.
| GET  /api/ngd002/v1/getCategory
| POST /api/ngd002/v1/getFramesByCategoryId   body: { category_id }
*/
Route::prefix('ngd002')->middleware(['auth.apitoken'])->group(function () {
    Route::get('/v1/getCategory', [Ngd002FrameApiController::class, 'getCategory']);
    Route::post('/v1/getFramesByCategoryId', [Ngd002FrameApiController::class, 'getFramesByCategoryId']);
    Route::get('/v1/getGreetings', [Ngd002GreetingApiController::class, 'getGreetings']);
    Route::get('/v1/get_frame_category', [Ngd002CollageFrameApiController::class, 'get_frame_category']);
    Route::post('/v1/get_frame_by_category_id', [Ngd002CollageFrameApiController::class, 'get_frame_by_category_id']);
    Route::get('/v1/getVideoCategory', [Ngd002VideoTemplateApiController::class, 'getVideoCategory']);
    Route::post('/v1/getVideoTemplatesByCategoryId', [Ngd002VideoTemplateApiController::class, 'getVideoTemplatesByCategoryId']);
});

Route::prefix('{app}')->middleware(['app.route', 'auth.apitoken'])->group(function () {
    Route::get('/v1/getFrameCategories', [Ngd001FrameApiController::class, 'getFrameCategories']);
    Route::post('/v1/getFramesByCategoryId', [Ngd001FrameApiController::class, 'getFramesByCategoryId']);
    Route::post('/v1/getMonthlyFrameByCategoryId', [Ngd001MilestoneFrameApiController::class, 'getMonthlyFrameByCategoryId']);
});
