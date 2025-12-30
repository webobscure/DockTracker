<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContainerUpdateController;

Route::post('/v1/updates/container', [ContainerUpdateController::class, 'store']);
