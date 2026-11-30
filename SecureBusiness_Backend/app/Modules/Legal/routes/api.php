<?php
use Illuminate\Support\Facades\Route;
use App\Modules\Legal\Http\Controllers\TermsController;
Route::get('/terms/current',[TermsController::class,'current']);
Route::get('/terms/history',[TermsController::class,'history']);
Route::middleware(['auth:sanctum','organization'])->group(function(){Route::get('/terms/acceptance-status',[TermsController::class,'acceptanceStatus']);Route::post('/terms/accept',[TermsController::class,'accept']);});
Route::middleware(['auth:sanctum'])->prefix('admin/terms')->group(function(){Route::post('/drafts',[TermsController::class,'createDraft']);Route::put('/drafts/{id}',[TermsController::class,'updateDraft']);Route::patch('/drafts/{id}/publish',[TermsController::class,'publishDraft']);Route::post('/publish',[TermsController::class,'publish']);});
