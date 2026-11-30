<?php
namespace App\Modules\Subscriptions\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Http\Request;
class SubscriptionPlanAdminController extends Controller {
 private function guard(Request $r): void {abort_unless($r->user()->hasGlobalRole('superadministrador'),403);}
 public function store(Request $r){$this->guard($r);$d=$r->validate(['code'=>'required|string|max:50|alpha_dash|unique:subscription_plans,code','name'=>'required|string|max:100','description'=>'nullable|string','price'=>'nullable|numeric|min:0','currency'=>'required|string|size:3','billing_interval'=>'required|in:trial,monthly,yearly','duration_days'=>'nullable|integer|min:1','seats_limit'=>'required|integer|min:1','features'=>'nullable|array','limits'=>'nullable|array','is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0']);return response()->json(SubscriptionPlan::create($d),201);}
 public function update(Request $r,int $id){$this->guard($r);$p=SubscriptionPlan::findOrFail($id);$d=$r->validate(['name'=>'sometimes|string|max:100','description'=>'nullable|string','price'=>'nullable|numeric|min:0','currency'=>'sometimes|string|size:3','billing_interval'=>'sometimes|in:trial,monthly,yearly','duration_days'=>'nullable|integer|min:1','seats_limit'=>'sometimes|integer|min:1','features'=>'nullable|array','limits'=>'nullable|array','is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0']);$p->update($d);return $p->fresh();}
 public function destroy(Request $r,int $id){$this->guard($r);$p=SubscriptionPlan::findOrFail($id);abort_if($p->subscriptions()->exists(),409,'No se puede eliminar un plan que tiene suscripciones. Desactívelo.');$p->delete();return response()->noContent();}
}
