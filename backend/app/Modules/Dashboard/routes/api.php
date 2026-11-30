<?php
use Illuminate\Support\Facades\Route;
use App\Modules\Dashboard\Http\Controllers\DashboardController;
Route::middleware(['auth:sanctum','organization'])->get('/dashboard/summary',[DashboardController::class,'summary']);
