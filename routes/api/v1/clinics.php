<?php

use App\Http\Controllers\Admin\ClinicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Clinic Routes
|--------------------------------------------------------------------------
|
| Prefix inherited from:
| /api/v1
|
| Middleware inherited from:
| auth:sanctum
|
| Endpoints:
| - GET /clinics       List the clinics of the user's tenant
| - GET /clinics/{id}  Show one clinic
| - PUT /clinics/{id}  Update one clinic (owner only)
|
| {id} must be a UUID; anything else gets a 404 before the controller.
|
*/

Route::prefix('clinics')->group(function () {

    Route::get('/', [ClinicController::class, 'index']);

    Route::get('/{id}', [ClinicController::class, 'show'])->whereUuid('id');

    Route::put('/{id}', [ClinicController::class, 'update'])->whereUuid('id');
});