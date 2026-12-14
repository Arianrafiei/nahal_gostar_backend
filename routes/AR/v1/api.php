<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrganController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', 'login')->middleware('throttle:5,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('permissions')->middleware('permission:permissions.view')->group(function () {
        Route::get('/', [RoleController::class, 'permissions']);
    });

    Route::prefix('roles')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:roles.view');
        Route::post('/', 'store')->middleware('permission:roles.create');
        Route::get('/{id}', 'show')->middleware('permission:roles.view');
        Route::put('/{id}', 'update')->middleware('permission:roles.update');
        Route::patch('/{id}', 'update')->middleware('permission:roles.update');
        Route::delete('/{id}', 'destroy')->middleware('permission:roles.delete');
    });

    Route::prefix('users')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:users.view');
        Route::post('/', 'store')->middleware('permission:users.create');
        Route::get('/trashed', 'trashed')->middleware('permission:users.view');
        Route::get('/{id}', 'show')->middleware('permission:users.view');
        Route::put('/{id}', 'update')->middleware('permission:users.update');
        Route::patch('/{id}', 'update')->middleware('permission:users.update');
        Route::put('/{id}/role', 'assignRole')->middleware('permission:users.assign-role');
        Route::delete('/{id}', 'destroy')->middleware('permission:users.delete');
        Route::post('/{id}/restore', 'restore')->middleware('permission:users.restore');
        Route::delete('/{id}/force', 'forceDestroy')->middleware('permission:users.force-delete');
    });

    Route::prefix('organs')->controller(OrganController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:organs.view');
        Route::post('/', 'store')->middleware('permission:organs.manage');
        Route::get('/available-users', 'availableUsers')->middleware('permission:organs.manage');
        Route::get('/{id}', 'show')->middleware('permission:organs.view');
        Route::put('/{id}', 'update')->middleware('permission:organs.manage');
        Route::patch('/{id}', 'update')->middleware('permission:organs.manage');
        Route::delete('/{id}', 'destroy')->middleware('permission:organs.manage');
        Route::post('/{id}/users', 'addUser')->middleware('permission:organs.manage');
        Route::delete('/{id}/users/{userId}', 'removeUser')->middleware('permission:organs.manage');
    });
});
