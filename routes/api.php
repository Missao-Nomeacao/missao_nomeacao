<?php

use App\Http\Controllers\Api\ConciliacaoPublicController;
use App\Http\Controllers\Api\DepoimentoPublicController;
use App\Http\Controllers\Api\TurmaPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/turmas', [TurmaPublicController::class, 'index']);
Route::get('/turmas/{slug}', [TurmaPublicController::class, 'show']);
Route::get('/depoimentos', [DepoimentoPublicController::class, 'index']);

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/conciliacao', [ConciliacaoPublicController::class, 'index']);
    Route::post('/conciliacao/resultados', [ConciliacaoPublicController::class, 'store']);
});
