<?php

use Illuminate\Support\Facades\Route;

Route::prefix('ar/v1')->group(function () {
    include base_path('routes/AR/v1/api.php');
});