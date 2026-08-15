<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PipelineController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserRoleController;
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

    // Role management (admin only, enforced by the "manage-roles" gate).
    Route::apiResource('roles', RoleController::class);

    Route::post('/users/{user}/roles', [UserRoleController::class, 'store']);
    Route::put('/users/{user}/roles', [UserRoleController::class, 'update']);
    Route::delete('/users/{user}/roles/{role}', [UserRoleController::class, 'destroy']);
});
