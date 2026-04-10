<?php

use App\Http\Controllers\SquareupAccountController;
use App\Http\Controllers\SquareupCardController;
use App\Http\Controllers\SquareupCustomerProfileController;
use App\Http\Controllers\SquareupPaymentController;
use Illuminate\Support\Facades\Route;

//import auth controller
use App\Http\Middleware\AuthenticateWithAuthServer;

/*
****************************************************
AUTH MIDDLEWARE
****************************************************
*/


Route::prefix('/v1')->group(function () {


    Route::middleware(AuthenticateWithAuthServer::class)->group(function () {
        //
        Route::get('/user/details', ['App\Http\Controllers\UserController', 'index']);

        // Account
        Route::get('/accounts', [SquareupAccountController::class, 'index']);
        Route::put('/account', [SquareupAccountController::class, 'store']);
        Route::patch('/account/{uuid}', [SquareupAccountController::class, 'update'])->whereUuid('uuid');
        Route::get('/account/{uuid}', [SquareupAccountController::class, 'show'])->whereUuid('uuid');
        Route::delete('/account/{uuid}', [SquareupAccountController::class, 'destroy'])->whereUuid('uuid');

        // Customer Profile
        Route::get('/customers', [SquareupCustomerProfileController::class, 'index']);
        Route::put('/customer', [SquareupCustomerProfileController::class, 'store']);
        Route::patch('/customer/{uuid}', [SquareupCustomerProfileController::class, 'update'])->whereUuid('uuid');
        Route::get('/customer/{uuid}', [SquareupCustomerProfileController::class, 'show'])->whereUuid('uuid');
        Route::delete('/customer/{uuid}', [SquareupCustomerProfileController::class, 'destroy'])->whereUuid('uuid');

        // Card On File
        Route::get('/cards', [SquareupCardController::class, 'index']);
        Route::put('/card', [SquareupCardController::class, 'store']);
        Route::get('/card/{uuid}', [SquareupCardController::class, 'show'])->whereUuid('uuid');
        Route::delete('/card/{uuid}', [SquareupCardController::class, 'destroy'])->whereUuid('uuid');
        Route::patch('/card/{uuid}', [SquareupCardController::class, 'set_as_default'])->whereUuid('uuid');

        // Payments
        Route::get('/payments', [SquareupPaymentController::class, 'index']);
        Route::put('/payments', [SquareupPaymentController::class, 'process']);

        Route::prefix('/admin')
            ->middleware(\App\Http\Middleware\CheckAdminUser::class)
            ->group(function () {});
    });
});
