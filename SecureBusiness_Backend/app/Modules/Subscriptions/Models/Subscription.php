<?php
namespace App\Modules\Subscriptions\Models;
use Illuminate\Database\Eloquent\Model;
class Subscription extends Model {
 protected $fillable=['organization_id','plan_id','license_id','status','starts_at','trial_ends_at','current_period_start','current_period_end','cancel_at_period_end','canceled_at','external_reference','metadata'];
 protected function casts(): array{return ['starts_at'=>'datetime','trial_ends_at'=>'datetime','current_period_start'=>'datetime','current_period_end'=>'datetime','cancel_at_period_end'=>'boolean','canceled_at'=>'datetime','metadata'=>'array'];}
 public function organization(){return $this->belongsTo(\App\Models\Organization::class);}
 public function plan(){return $this->belongsTo(SubscriptionPlan::class,'plan_id');}
 public function license(){return $this->belongsTo(\App\Modules\Licensing\Models\License::class);}
}
