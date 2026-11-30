<?php
use Illuminate\Support\Facades\Route;
use App\Modules\Licensing\Http\Controllers\LicenseController;
Route::middleware(['auth:sanctum','organization'])->prefix('licenses')->group(function(){
 Route::get('/current',[LicenseController::class,'current']);
 Route::get('/history',[LicenseController::class,'history']);
});
Route::middleware(['auth:sanctum'])->prefix('admin/licenses')->group(function(){
 Route::get('/',[LicenseController::class,'all']);
 Route::post('/',[LicenseController::class,'issue']);
 Route::patch('/{id}/status',[LicenseController::class,'setStatus']);
});
