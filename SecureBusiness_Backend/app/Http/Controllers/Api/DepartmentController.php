<?php
namespace App\Http\Controllers\Api;
use App\Models\Department; use Illuminate\Http\Request; use App\Services\AuditService; use App\Services\AlertService;
class DepartmentController extends ApiController {
 public function index(Request $r){return $this->scoped(new Department,$r)->latest()->paginate(20);}
 public function store(Request $r,AuditService $audit,AlertService $alerts){$data=$r->validate(['name'=>'required|string|max:150','description'=>'nullable|string']);$data['organization_id']=$this->org($r);$item=Department::create($data);$audit->record($this->org($r),$r->user()->id,'created','department', $item->id);return response()->json($item,201);}
 public function show(Request $r,int $id){return $this->scoped(new Department,$r)->findOrFail($id);}
 public function update(Request $r,int $id,AuditService $audit,AlertService $alerts){$item=$this->scoped(new Department,$r)->findOrFail($id);$data=$r->validate(['name'=>'required|string|max:150','description'=>'nullable|string']);$item->update($data);$audit->record($this->org($r),$r->user()->id,'updated','department',$item->id);return $item;}
 public function destroy(Request $r,int $id,AuditService $audit){$item=$this->scoped(new Department,$r)->findOrFail($id);$audit->record($this->org($r),$r->user()->id,'deleted','department',$item->id);$item->delete();return response()->noContent();}
}
