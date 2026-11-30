<?php
namespace App\Modules\Licensing\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Modules\Licensing\Models\License;
use App\Modules\Licensing\Services\LicenseService;
use App\Services\AuditService;
use Illuminate\Http\Request;
class LicenseController extends Controller {
 public function current(Request $r){$org=(int)$r->attributes->get('activeOrganization')->id;$license=License::where('organization_id',$org)->latest()->first();return response()->json(['license'=>$license,'is_valid'=>$license?->isUsable()??false]);}
 public function history(Request $r){return License::where('organization_id',(int)$r->attributes->get('activeOrganization')->id)->latest()->paginate(20);}
 public function all(Request $r){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);return License::with('organization:id,name')->latest()->paginate(30);}
 public function issue(Request $r,LicenseService $service,AuditService $audit){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$d=$r->validate(['organization_id'=>'required|exists:organizations,id','type'=>'required|in:trial,standard,professional,enterprise','status'=>'sometimes|in:pending,active','seats_limit'=>'required|integer|min:1|max:10000','features'=>'nullable|array','starts_at'=>'nullable|date','expires_at'=>'nullable|date|after:starts_at','notes'=>'nullable|string|max:2000']);[$license,$key]=$service->issue($d['organization_id'],$d,$r->user()->id);$audit->record($license->organization_id,$r->user()->id,'license_issued','license',$license->id);return response()->json(['license'=>$license,'license_key'=>$key,'warning'=>'La clave completa solo se muestra en esta respuesta.'],201);}
 public function setStatus(Request $r,int $id,AuditService $audit){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$d=$r->validate(['status'=>'required|in:active,suspended,revoked']);$l=License::findOrFail($id);$l->update(['status'=>$d['status']]);$audit->record($l->organization_id,$r->user()->id,'license_'.$d['status'],'license',$l->id);return $l->fresh();}
}
