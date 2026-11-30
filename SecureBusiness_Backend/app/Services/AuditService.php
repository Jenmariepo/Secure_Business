<?php
namespace App\Services;
use App\Models\AuditLog;
class AuditService { public function record(int $organizationId, ?int $userId, string $action, string $type, ?int $entityId=null, array $details=[]): void { AuditLog::create(['organization_id'=>$organizationId,'user_id'=>$userId,'action'=>$action,'entity_type'=>$type,'entity_id'=>$entityId,'details'=>$details,'created_at'=>now()]); } }
