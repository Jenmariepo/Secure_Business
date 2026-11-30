<?php
namespace App\Modules\Subscriptions\Models;
use Illuminate\Database\Eloquent\Model;
class SubscriptionPlan extends Model {
 protected $fillable=['code','name','description','price','currency','billing_interval','duration_days','seats_limit','features','limits','is_active','sort_order'];
 protected function casts(): array{return ['price'=>'decimal:2','features'=>'array','limits'=>'array','is_active'=>'boolean'];}
 public function subscriptions(){return $this->hasMany(Subscription::class,'plan_id');}
}
