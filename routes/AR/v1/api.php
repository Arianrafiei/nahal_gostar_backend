<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrganController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')
    ->controller(AuthController::class)
    ->group(function () {

        // Login
        Route::post('/login', 'login')
            ->middleware('throttle:5,1');

        // Authenticated routes
        Route::middleware('auth:sanctum')->group(function () {

            Route::get('/me', 'me');

            Route::post('/logout', 'logout');

        });
    });


/*
|--------------------------------------------------------------------------
| User Management Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')
    ->prefix('users')
    ->controller(UserController::class)
    ->group(function () {

        // List users
        Route::get('/', 'index');

        // Create user
        Route::post('/', 'store');

        // List deleted users
        Route::get('/trashed', 'trashed');

        // Show user
        Route::get('/{id}', 'show');

        // Update user
        Route::put('/{id}', 'update');
        Route::patch('/{id}', 'update');

        // Delete user (Soft Delete)
        Route::delete('/{id}', 'destroy');

        // Restore deleted user
        Route::post('/{id}/restore', 'restore');

        // Permanently delete user
        Route::delete('/{id}/force', 'forceDestroy');

    });


/*
|--------------------------------------------------------------------------
| Organ Management Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')
    ->prefix('organs')
    ->controller(OrganController::class)
    ->group(function () {

        // List all organs
        Route::get('/', 'index');

        // Create organ
        Route::post('/', 'store');

        // List users available for organ assignment
        Route::get('/available-users', 'availableUsers');

        // Show organ details
        Route::get('/{id}', 'show');

        // Update organ
        Route::put('/{id}', 'update');
        Route::patch('/{id}', 'update');

        // Delete organ
        Route::delete('/{id}', 'destroy');


        /*
        |--------------------------------------------------------------------------
        | Organ Users
        |--------------------------------------------------------------------------
        */

        // Add user to organ
        Route::post('/{id}/users', 'addUser');

        // Remove user from organ
        Route::delete('/{id}/users/{userId}', 'removeUser');

    });
