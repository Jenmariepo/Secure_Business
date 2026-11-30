<?php
namespace App\Http\Controllers\Api;
use App\Models\Alert; use Illuminate\Http\Request;
class AlertController extends ApiController { public function index(Request $r){return Alert::where('organization_id',$this->org($r))->where(fn($q)=>$q->whereNull('user_id')->orWhere('user_id',$r->user()->id))->latest()->paginate(30);} public function read(Request $r,int $id){$a=Alert::where('organization_id',$this->org($r))->where(fn($q)=>$q->whereNull('user_id')->orWhere('user_id',$r->user()->id))->findOrFail($id);$a->update(['is_read'=>true,'read_at'=>now()]);return $a;} }
