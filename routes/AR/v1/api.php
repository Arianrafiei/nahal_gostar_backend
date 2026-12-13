<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->controller(UserController::class)->group(function () {

    Route::get('/', 'index');

    Route::post('/', 'store');

    Route::get('/trashed', 'trashed');

    Route::get('/{id}', 'show');

    Route::put('/{id}', 'update');

    Route::patch('/{id}', 'update');

    Route::delete('/{id}', 'destroy');

    Route::post('/{id}/restore', 'restore');

    Route::delete('/{id}/force', 'forceDestroy');

});