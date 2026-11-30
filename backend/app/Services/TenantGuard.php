<?php
namespace App\Services;
use App\Models\{User,Department,Asset,Vulnerability};
use Illuminate\Validation\ValidationException;
class TenantGuard {
 public function user(?int $id,int $org):void{if($id && !User::whereKey($id)->whereHas('memberships',fn($q)=>$q->where('organization_id',$org))->exists())throw ValidationException::withMessages(['assigned_to'=>'El usuario no pertenece a la organización activa.']);}
 public function department(?int $id,int $org):void{if($id && !Department::whereKey($id)->where('organization_id',$org)->exists())throw ValidationException::withMessages(['department_id'=>'El departamento no pertenece a la organización activa.']);}
 public function asset(int $id,int $org):void{if(!Asset::whereKey($id)->where('organization_id',$org)->exists())throw ValidationException::withMessages(['asset_id'=>'El activo no pertenece a la organización activa.']);}
 public function vulnerability(?int $id,int $org):void{if($id && !Vulnerability::whereKey($id)->where('organization_id',$org)->exists())throw ValidationException::withMessages(['vulnerability_id'=>'La vulnerabilidad no pertenece a la organización activa.']);}
}
