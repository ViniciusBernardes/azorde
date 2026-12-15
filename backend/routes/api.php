<?php

use App\Http\Controllers\Api\FreightController;
use App\Http\Controllers\Api\InfinitePayWebhookController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::get('/site', [SiteController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::post('/frete', [FreightController::class, 'store']);
Route::get('/workshops', [WorkshopController::class, 'index']);
Route::get('/workshops/enrollments/{enrollment}', [WorkshopController::class, 'enrollment']);
Route::get('/workshops/{slug}', [WorkshopController::class, 'show']);
Route::post('/workshops/{slug}/enrollments', [WorkshopController::class, 'enroll']);
Route::post('/infinitepay/webhook', InfinitePayWebhookController::class);
Route::post('/pagbank/webhook', InfinitePayWebhookController::class); // alias legado
