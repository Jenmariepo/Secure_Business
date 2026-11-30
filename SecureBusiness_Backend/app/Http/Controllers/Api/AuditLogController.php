<?php
namespace App\Http\Controllers\Api;
use App\Models\AuditLog; use Illuminate\Http\Request;
class AuditLogController extends ApiController { public function index(Request $r){$q=AuditLog::where('organization_id',$this->org($r))->with('user:id,name,email');if($r->filled('user_id'))$q->where('user_id',$r->integer('user_id'));if($r->filled('from'))$q->whereDate('created_at','>=',$r->date('from'));if($r->filled('to'))$q->whereDate('created_at','<=',$r->date('to'));return $q->latest('created_at')->paginate(50);} }
