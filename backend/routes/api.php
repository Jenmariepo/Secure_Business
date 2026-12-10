<?php
use Illuminate\Support\Facades\Route;use App\Http\Controllers\Api\{AuthController,OrganizationController,UserController,DepartmentController,AssetController,AssetMonitoringController,IncidentController,VulnerabilityController,RiskController,AlertController,AuditLogController,ReportController,SecureAIController,IncidentWorkflowController,ReportExportController,RoleController,RecommendationController};
Route::prefix('auth')->group(function(){Route::post('login',[AuthController::class,'login'])->middleware('throttle:10,1');Route::post('forgot-password',[AuthController::class,'forgotPassword'])->middleware('throttle:5,1');Route::post('reset-password',[AuthController::class,'resetPassword'])->middleware('throttle:5,1');Route::middleware('auth:sanctum')->post('logout',[AuthController::class,'logout']);});
Route::post('monitoring/heartbeat',[AssetMonitoringController::class,'heartbeat'])->middleware('throttle:120,1');
Route::post('monitoring/claim',[AssetMonitoringController::class,'claimInstaller'])->middleware('throttle:10,1');
Route::middleware(['auth:sanctum','organization'])->group(function(){
 Route::get('me',[AuthController::class,'me']);
 Route::apiResource('organizations',OrganizationController::class)->only(['index','store','show','update','destroy']);
 Route::middleware('permission:users.manage')->apiResource('users',UserController::class);
 Route::get('directory/users',[UserController::class,'directory']);
 Route::middleware('permission:users.manage')->get('roles',[RoleController::class,'index']);Route::middleware('permission:users.manage')->get('permissions',[RoleController::class,'permissions']);
 Route::middleware('permission:departments.manage')->apiResource('departments',DepartmentController::class);
 Route::middleware('permission:assets.view')->group(function(){Route::get('assets',[AssetController::class,'index']);Route::get('assets/{id}',[AssetController::class,'show']);});Route::middleware('permission:assets.manage')->group(function(){Route::post('assets',[AssetController::class,'store']);Route::put('assets/{id}',[AssetController::class,'update']);Route::delete('assets/{id}',[AssetController::class,'destroy']);});
 Route::middleware('permission:assets.view')->get('monitoring/assets',[AssetMonitoringController::class,'statuses']);Route::middleware('permission:assets.manage')->group(function(){Route::post('assets/{id}/monitoring/token',[AssetMonitoringController::class,'issueToken']);Route::delete('assets/{id}/monitoring/token',[AssetMonitoringController::class,'revokeToken']);});
 Route::middleware('permission:incidents.view')->group(function(){Route::get('incidents',[IncidentController::class,'index']);Route::get('incidents/{id}',[IncidentController::class,'show']);Route::get('incidents/{incidentId}/evidences/{evidenceId}',[IncidentWorkflowController::class,'downloadEvidence']);});Route::middleware('permission:incidents.create')->post('incidents',[IncidentController::class,'store']);Route::middleware('permission:incidents.manage')->group(function(){Route::put('incidents/{id}',[IncidentController::class,'update']);Route::delete('incidents/{id}',[IncidentController::class,'destroy']);Route::patch('incidents/{id}/status',[IncidentWorkflowController::class,'transition']);Route::post('incidents/{id}/assets',[IncidentWorkflowController::class,'attachAsset']);Route::post('incidents/{id}/evidences',[IncidentWorkflowController::class,'uploadEvidence']);});
 Route::middleware('permission:vulnerabilities.view')->group(function(){Route::get('vulnerabilities',[VulnerabilityController::class,'index']);Route::get('vulnerabilities/{id}',[VulnerabilityController::class,'show']);});Route::middleware('permission:vulnerabilities.manage')->apiResource('vulnerabilities',VulnerabilityController::class)->except(['index','show']);
 Route::middleware('permission:risks.view')->group(function(){Route::get('risks',[RiskController::class,'index']);Route::get('risks/{id}',[RiskController::class,'show']);});Route::middleware('permission:risks.manage')->apiResource('risks',RiskController::class)->except(['index','show']);
 Route::middleware('permission:vulnerabilities.manage')->group(function(){Route::get('recommendations',[RecommendationController::class,'index']);Route::post('recommendations',[RecommendationController::class,'store']);Route::put('recommendations/{id}',[RecommendationController::class,'update']);});
 Route::middleware('permission:alerts.view')->group(function(){Route::get('alerts',[AlertController::class,'index']);Route::patch('alerts/{id}/read',[AlertController::class,'read']);});
 Route::middleware('permission:audit.view')->get('audit-logs',[AuditLogController::class,'index']);Route::middleware('permission:reports.view')->group(function(){Route::get('reports/security',[ReportController::class,'security']);Route::get('reports/security.pdf',[ReportExportController::class,'pdf']);Route::get('reports/security.xlsx',[ReportExportController::class,'excel']);});
 Route::middleware('permission:secureai.use')->prefix('secure-ai')->group(function(){Route::post('ask',[SecureAIController::class,'ask'])->middleware('throttle:20,1');Route::post('analyze',[SecureAIController::class,'analyze'])->middleware('throttle:10,1');Route::get('conversations',[SecureAIController::class,'conversations']);});
});

// Modular feature routes: registration, licensing, subscriptions, legal and dashboard.
require app_path('Modules/Registration/routes/api.php');
require app_path('Modules/Licensing/routes/api.php');
require app_path('Modules/Subscriptions/routes/api.php');
require app_path('Modules/Legal/routes/api.php');
require app_path('Modules/Dashboard/routes/api.php');

