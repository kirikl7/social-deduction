<?php

use App\Http\Controllers\{AuthController, CatalogController, CalculationController, TaxCaseController, AdminController};
use Illuminate\Support\Facades\Route;

Route::get('/catalog', [CatalogController::class, 'index']);
Route::get('/articles', [CatalogController::class, 'articles']);
Route::middleware('throttle:calculate')->post('/calculations/preview', [CalculationController::class, 'preview']);
Route::middleware('throttle:pdf')->post('/calculations/pdf', [CalculationController::class, 'pdf']);
Route::middleware('throttle:auth')->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgot']);
    Route::post('/auth/reset-password', [AuthController::class, 'reset']);
});
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/cases', [TaxCaseController::class, 'index']);
    Route::post('/cases', [TaxCaseController::class, 'store'])->middleware('throttle:calculate');
    Route::get('/cases/{case}', [TaxCaseController::class, 'show']);
    Route::delete('/cases/{case}', [TaxCaseController::class, 'destroy']);
    Route::patch('/cases/{case}/checklist/{item}', [TaxCaseController::class, 'checklist']);
    Route::get('/cases/{case}/pdf', [TaxCaseController::class, 'pdf'])->middleware('throttle:pdf');
    Route::prefix('admin')->middleware('admin')->group(function (): void {
        Route::get('/audit', [AdminController::class, 'audit']);
        Route::get('/{entity}', [AdminController::class, 'index']);
        Route::post('/{entity}', [AdminController::class, 'store']);
        Route::put('/{entity}/{id}', [AdminController::class, 'update']);
        Route::delete('/{entity}/{id}', [AdminController::class, 'destroy']);
    });
});
