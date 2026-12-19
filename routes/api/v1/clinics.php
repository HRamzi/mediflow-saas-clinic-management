<?php

use App\Http\Controllers\Admin\ClinicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Clinincs Routes
|--------------------------------------------------------------------------
|
| Prefix inherited from:
| /api/v1
|
| Middleware inherited from:
| auth:sanctum
|
| Endpoints:
| - GET /clinics
| - GET /clinics/{id}
| - PUT /clinics/{id}
|
*/

Route::prefix('clinics')->group(function () {

    Route::get('/', [ClinicController::class, 'index']);

    Route::get('/{id}', [ClinicController::class, 'show'])->whereUuid('id');

    Route::put('/{id}', [ClinicController::class, 'update'])->whereUuid('id');
});