<?php

use App\Http\Controllers\PreviewEmailController;
use App\Http\Controllers\SendEmailController;
use Illuminate\Support\Facades\Route;


Route::post('api/v1/email/preview', PreviewEmailController::class);
Route::post('api/v1/email/send', SendEmailController::class);
