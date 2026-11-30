<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Legal\Models\TermsDocument;
use App\Models\Organization;
use App\Modules\Licensing\Models\License;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Support\Str;
class ModularPlatformSeeder extends Seeder {
 public function run(): void {
  $plans=[
   ['code'=>'trial','name'=>'Prueba gratuita','description'=>'Acceso de evaluación por tiempo limitado.','price'=>0,'currency'=>'DOP','billing_interval'=>'trial','duration_days'=>14,'seats_limit'=>5,'features'=>['dashboard','assets','incidents','vulnerabilities','risks','alerts','reports','secure_ai'],'limits'=>['users'=>5,'organizations'=>1],'is_active'=>true,'sort_order'=>1],
   ['code'=>'starter','name'=>'Starter','description'=>'Plan inicial para pequeñas organizaciones. Precio por definir.','price'=>null,'currency'=>'DOP','billing_interval'=>'monthly','duration_days'=>null,'seats_limit'=>10,'features'=>['dashboard','assets','incidents','vulnerabilities','risks','alerts','reports'],'limits'=>['users'=>10,'organizations'=>1],'is_active'=>true,'sort_order'=>2],
   ['code'=>'professional','name'=>'Professional','description'=>'Plan ampliado con SecureAI. Precio por definir.','price'=>null,'currency'=>'DOP','billing_interval'=>'monthly','duration_days'=>null,'seats_limit'=>30,'features'=>['dashboard','assets','incidents','vulnerabilities','risks','alerts','reports','secure_ai'],'limits'=>['users'=>30,'organizations'=>1],'is_active'=>true,'sort_order'=>3],
   ['code'=>'enterprise','name'=>'Enterprise','description'=>'Plan empresarial configurable. Precio por definir.','price'=>null,'currency'=>'DOP','billing_interval'=>'yearly','duration_days'=>null,'seats_limit'=>250,'features'=>['dashboard','assets','incidents','vulnerabilities','risks','alerts','reports','secure_ai','advanced_audit'],'limits'=>['users'=>250,'organizations'=>5],'is_active'=>true,'sort_order'=>4],
  ];
  foreach($plans as $plan){$code=$plan['code'];unset($plan['code']);SubscriptionPlan::updateOrCreate(['code'=>$code],$plan);}
  $trial=SubscriptionPlan::where('code','trial')->firstOrFail();
  foreach(Organization::whereIn('name',['Empresa A - Tecnología','Empresa B - Servicios administrativos','Empresa C - Transporte'])->get() as $org){
   $license=License::where('organization_id',$org->id)->latest()->first();
   if(!$license){$key='SB-DEMO-'.strtoupper(Str::random(12));$license=License::create(['organization_id'=>$org->id,'license_key_hash'=>hash('sha256',$key),'license_key_prefix'=>'SB-DEMO','type'=>'trial','status'=>'active','seats_limit'=>$trial->seats_limit,'features'=>$trial->features,'starts_at'=>now(),'expires_at'=>now()->addDays(14),'notes'=>'Licencia de demostración']);}
   Subscription::firstOrCreate(['organization_id'=>$org->id,'plan_id'=>$trial->id,'status'=>'trialing'],['license_id'=>$license->id,'starts_at'=>now(),'trial_ends_at'=>now()->addDays(14),'current_period_start'=>now(),'current_period_end'=>now()->addDays(14)]);
  }
  TermsDocument::firstOrCreate(['version'=>'1.0'],['title'=>'Términos y condiciones de SecureBusiness','content'=>'DOCUMENTO DE DEMOSTRACIÓN. Este texto es una plantilla técnica para probar el módulo de términos y condiciones de SecureBusiness. Antes de publicar el sistema, la empresa propietaria debe sustituirlo por sus términos definitivos, incluyendo identificación del proveedor, alcance del servicio, obligaciones de las partes, privacidad y tratamiento de datos, seguridad, disponibilidad, licencias, pagos y cancelaciones, limitaciones de responsabilidad, propiedad intelectual, soporte, modificaciones, legislación aplicable y canales de contacto. La aceptación registrada acredita que el usuario confirmó esta versión en la fecha indicada.','status'=>'published','effective_at'=>now()]);
 }
}
