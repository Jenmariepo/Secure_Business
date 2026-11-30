<?php
namespace App\Modules\Legal\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Modules\Legal\Models\{TermsDocument,TermsAcceptance};
use Illuminate\Http\Request;
class TermsController extends Controller {
 public function current(){return TermsDocument::published()->latest('effective_at')->firstOrFail();}
 public function acceptanceStatus(Request $r){$doc=TermsDocument::published()->latest('effective_at')->firstOrFail();$org=$r->attributes->get('activeOrganization')->id;$acceptance=TermsAcceptance::where('terms_document_id',$doc->id)->where('user_id',$r->user()->id)->where('organization_id',$org)->first();return response()->json(['current_version'=>$doc->version,'accepted'=>(bool)$acceptance,'accepted_at'=>$acceptance?->accepted_at]);}
 public function history(){return TermsDocument::whereIn('status',['published','archived'])->orderByDesc('effective_at')->get(['id','version','title','status','effective_at']);}
 public function accept(Request $r){$d=$r->validate(['version'=>'required|string|max:30']);$doc=TermsDocument::published()->where('version',$d['version'])->firstOrFail();$org=$r->attributes->get('activeOrganization')->id;$a=TermsAcceptance::firstOrCreate(['terms_document_id'=>$doc->id,'user_id'=>$r->user()->id,'organization_id'=>$org],['ip_address'=>$r->ip(),'user_agent'=>substr((string)$r->userAgent(),0,500),'accepted_at'=>now()]);return response()->json(['message'=>'Aceptación registrada.','acceptance'=>$a],201);}
 public function updateDraft(Request $r,int $id){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$doc=TermsDocument::where('status','draft')->findOrFail($id);$d=$r->validate(['version'=>'sometimes|string|max:30|unique:terms_documents,version,'.$doc->id,'title'=>'sometimes|string|max:180','content'=>'sometimes|string|min:100']);$doc->update($d);return $doc->fresh();}
 public function publishDraft(Request $r,int $id){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$doc=TermsDocument::where('status','draft')->findOrFail($id);$doc->update(['status'=>'published','published_by'=>$r->user()->id,'effective_at'=>now()]);return $doc->fresh();}
 public function publish(Request $r){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$d=$r->validate(['version'=>'required|string|max:30|unique:terms_documents,version','title'=>'required|string|max:180','content'=>'required|string|min:100','effective_at'=>'nullable|date']);$doc=TermsDocument::create([...$d,'status'=>'published','published_by'=>$r->user()->id,'effective_at'=>$d['effective_at']??now()]);return response()->json($doc,201);}
 public function createDraft(Request $r){abort_unless($r->user()->hasGlobalRole('superadministrador'),403);$d=$r->validate(['version'=>'required|string|max:30|unique:terms_documents,version','title'=>'required|string|max:180','content'=>'required|string|min:100']);return response()->json(TermsDocument::create([...$d,'status'=>'draft']),201);}
}
