<?php
use Illuminate\Support\Facades\Route;
use App\Modules\Registration\Http\Controllers\RegistrationController;
Route::post('/registration/register',[RegistrationController::class,'register'])->middleware('throttle:5,1');
Route::post('/auth/register',[RegistrationController::class,'register'])->middleware('throttle:5,1');
