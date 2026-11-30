<?php
namespace App\Http\Controllers\Api;
use App\Models\Recommendation;use App\Models\Vulnerability;use Illuminate\Http\Request;use App\Services\AuditService;use App\Services\TenantGuard;
class RecommendationController extends ApiController {
 public function index(Request $r){return Recommendation::where('organization_id',$this->org($r))->with('vulnerability:id,title,severity')->latest()->paginate(20);}
 public function store(Request $r,AuditService $audit,TenantGuard $guard){$d=$r->validate(['vulnerability_id'=>'required|integer','description'=>'required|string','status'=>'sometimes|in:pending,accepted,rejected,completed','source'=>'sometimes|in:manual,secureai']);$guard->vulnerability($d['vulnerability_id'],$this->org($r));$d['organization_id']=$this->org($r);$item=Recommendation::create($d);$audit->record($this->org($r),$r->user()->id,'created','recommendation',$item->id);return response()->json($item,201);}
 public function update(Request $r,int $id,AuditService $audit){$item=Recommendation::where('organization_id',$this->org($r))->findOrFail($id);$d=$r->validate(['description'=>'sometimes|string','status'=>'sometimes|in:pending,accepted,rejected,completed']);$item->update($d);$audit->record($this->org($r),$r->user()->id,'updated','recommendation',$item->id);return $item;}
}
