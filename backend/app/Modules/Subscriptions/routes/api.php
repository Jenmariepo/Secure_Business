<?php
use Illuminate\Support\Facades\Route;
use App\Modules\Subscriptions\Http\Controllers\{SubscriptionController,SubscriptionPlanAdminController};
Route::get('/subscription-plans',[SubscriptionController::class,'plans']);
Route::middleware(['auth:sanctum','organization'])->prefix('subscription')->group(function(){
 Route::get('/current',[SubscriptionController::class,'current']);
 Route::get('/history',[SubscriptionController::class,'history']);
 Route::post('/select-plan',[SubscriptionController::class,'selectPlan']);
 Route::post('/cancel',[SubscriptionController::class,'cancel']);
});
Route::middleware(['auth:sanctum'])->prefix('admin/subscriptions')->group(function(){Route::get('/',[SubscriptionController::class,'adminIndex']);Route::patch('/{id}/status',[SubscriptionController::class,'approve']);});
Route::middleware(['auth:sanctum'])->prefix('admin/subscription-plans')->group(function(){Route::post('/',[SubscriptionPlanAdminController::class,'store']);Route::put('/{id}',[SubscriptionPlanAdminController::class,'update']);Route::delete('/{id}',[SubscriptionPlanAdminController::class,'destroy']);});
