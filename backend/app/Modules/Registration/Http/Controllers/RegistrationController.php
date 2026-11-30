<?php
namespace App\Modules\Registration\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\{User,Organization,OrganizationUser,Role};
use App\Modules\Legal\Models\{TermsDocument,TermsAcceptance};
use App\Modules\Licensing\Services\LicenseService;
use App\Modules\Subscriptions\Models\{Subscription,SubscriptionPlan};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\Rules\Password;
class RegistrationController extends Controller {
 public function register(Request $request, LicenseService $licenses){
  $data=$request->validate(['organization_name'=>'required|string|max:180','legal_name'=>'nullable|string|max:200','organization_email'=>'required|email|max:190','phone'=>'nullable|string|max:40','name'=>'required|string|max:150','email'=>'required|email|max:190|unique:users,email','password'=>['required','confirmed',Password::min(10)->letters()->numbers()],'accept_terms'=>'accepted','terms_version'=>'required|string|max:30']);
  $terms=TermsDocument::published()->where('version',$data['terms_version'])->firstOrFail();
  $result=DB::transaction(function()use($data,$request,$licenses,$terms){
   $user=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'status'=>'active','email_verified_at'=>null]);
   $org=Organization::create(['name'=>$data['organization_name'],'legal_name'=>$data['legal_name']??null,'email'=>$data['organization_email'],'phone'=>$data['phone']??null,'status'=>'active']);
   $role=Role::where('name','administrador_empresarial')->firstOrFail();
   OrganizationUser::create(['organization_id'=>$org->id,'user_id'=>$user->id,'role_id'=>$role->id]);
   TermsAcceptance::create(['terms_document_id'=>$terms->id,'user_id'=>$user->id,'organization_id'=>$org->id,'ip_address'=>$request->ip(),'user_agent'=>substr((string)$request->userAgent(),0,500),'accepted_at'=>now()]);
   $plan=SubscriptionPlan::where('code','trial')->where('is_active',true)->firstOrFail();
   $days=(int)config('securebusiness.trial_days',14);$end=now()->addDays($days);
   [$license,$plainKey]=$licenses->issue($org->id,['type'=>'trial','status'=>'active','seats_limit'=>$plan->seats_limit,'features'=>$plan->features,'starts_at'=>now(),'expires_at'=>$end],null);
   $subscription=Subscription::create(['organization_id'=>$org->id,'plan_id'=>$plan->id,'license_id'=>$license->id,'status'=>'trialing','starts_at'=>now(),'trial_ends_at'=>$end,'current_period_start'=>now(),'current_period_end'=>$end]);
   return compact('user','org','license','plainKey','subscription');
  });
  $token=$result['user']->createToken('securebusiness-registration')->plainTextToken;
  return response()->json(['message'=>'Registro completado. Guarda la clave de licencia; se muestra una sola vez.','token'=>$token,'user'=>$result['user'],'organization'=>$result['org'],'license'=>['id'=>$result['license']->id,'key'=>$result['plainKey'],'type'=>$result['license']->type,'status'=>$result['license']->status,'expires_at'=>$result['license']->expires_at],'subscription'=>$result['subscription']->load('plan')],201);
 }
}
