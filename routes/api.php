<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PipelineController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/authenticate', [AuthController::class, 'authenticate']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/pipeline/all', [PipelineController::class, 'all']);
    Route::post('/pipelines/run/{pipeline}', [PipelineController::class, 'run']);

    Route::apiResource('pipelines', PipelineController::class)
        ->except(['index']);
});
