<?php
namespace App\Http\Controllers\Api;
use App\Models\Organization; use Illuminate\Http\Request; use App\Services\AuditService;
class OrganizationController extends ApiController {
 public function index(Request $r){return Organization::query()->when(!$r->user()->hasGlobalRole('superadministrador'),fn($q)=>$q->whereIn('id',$r->user()->organizations()->select('organizations.id')))->paginate(20);}
 public function store(Request $r,AuditService $a){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$d=$r->validate(['name'=>'required|string|max:180','legal_name'=>'nullable|string|max:200','email'=>'nullable|email|max:190','phone'=>'nullable|string|max:40','status'=>'sometimes|in:active,suspended,inactive']);$o=Organization::create($d);$a->record($o->id,$r->user()->id,'created','organization',$o->id);return response()->json($o,201);}
 public function show(Request $r,int $id){$o=Organization::whereKey($id)->when(!$r->user()->hasGlobalRole('superadministrador'),fn($q)=>$q->whereIn('id',$r->user()->organizations()->select('organizations.id')))->firstOrFail();return $o;}
 public function update(Request $r,int $id,AuditService $a){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$o=Organization::findOrFail($id);$d=$r->validate(['name'=>'required|string|max:180','legal_name'=>'nullable|string|max:200','email'=>'nullable|email|max:190','phone'=>'nullable|string|max:40','status'=>'sometimes|in:active,suspended,inactive']);$o->update($d);$a->record($o->id,$r->user()->id,'updated','organization',$o->id);return $o;}
 public function destroy(Request $r,int $id,AuditService $a){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$o=Organization::findOrFail($id);$o->update(['status'=>'inactive']);$a->record($o->id,$r->user()->id,'deactivated','organization',$o->id);return response()->json(['message'=>'Organización desactivada.']);}
}
