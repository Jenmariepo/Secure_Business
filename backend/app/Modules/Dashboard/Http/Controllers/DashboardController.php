<?php
namespace App\Modules\Dashboard\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\{Asset,Incident,Vulnerability,RiskAssessment};
use App\Models\Alert;
use App\Modules\Licensing\Models\License;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Http\Request;
class DashboardController extends Controller {
 public function summary(Request $r){$org=(int)$r->attributes->get('activeOrganization')->id;$license=License::where('organization_id',$org)->latest()->first();$subscription=Subscription::with('plan')->where('organization_id',$org)->latest()->first();return response()->json(['organization_id'=>$org,'indicators'=>['assets'=>Asset::where('organization_id',$org)->count(),'open_incidents'=>Incident::where('organization_id',$org)->whereNotIn('status',['resolved','closed'])->count(),'critical_incidents'=>Incident::where('organization_id',$org)->where('severity','critical')->whereNotIn('status',['resolved','closed'])->count(),'open_vulnerabilities'=>Vulnerability::where('organization_id',$org)->whereNotIn('status',['resolved','mitigated'])->count(),'risks'=>RiskAssessment::where('organization_id',$org)->count(),'unread_alerts'=>Alert::where('organization_id',$org)->where('user_id',$r->user()->id)->where('is_read',false)->count()],'license'=>['status'=>$license?->status,'expires_at'=>$license?->expires_at,'is_valid'=>$license?->isUsable()??false],'subscription'=>$subscription ? array_merge($subscription->only(['id','status','trial_ends_at','current_period_end']),['plan'=>$subscription->plan?->name]) : null]);}
}
