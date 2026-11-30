<?php
namespace App\Modules\Licensing\Models;
use Illuminate\Database\Eloquent\Model;
class License extends Model {
 protected $hidden=['license_key_hash'];
 protected $fillable=['organization_id','license_key_hash','license_key_prefix','type','status','seats_limit','features','starts_at','expires_at','issued_by','notes'];
 protected function casts(): array{return ['features'=>'array','starts_at'=>'datetime','expires_at'=>'datetime'];}
 public function organization(){return $this->belongsTo(\App\Models\Organization::class);}
 public function subscriptions(){return $this->hasMany(\App\Modules\Subscriptions\Models\Subscription::class);}
 public function isUsable(): bool{return $this->status==='active' && (!$this->starts_at || $this->starts_at->isPast()) && (!$this->expires_at || $this->expires_at->isFuture());}
}
