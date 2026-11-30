<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Organization extends Model {
 protected $fillable=['name','legal_name','email','phone','status'];
 public function users(){return $this->belongsToMany(User::class)->withPivot(['id','role_id'])->withTimestamps();}
 public function memberships(){return $this->hasMany(OrganizationUser::class);}
 public function departments(){return $this->hasMany(Department::class);}
 public function assets(){return $this->hasMany(Asset::class);}
 public function incidents(){return $this->hasMany(Incident::class);}
 public function vulnerabilities(){return $this->hasMany(Vulnerability::class);}
 public function risks(){return $this->hasMany(RiskAssessment::class);}
 public function alerts(){return $this->hasMany(Alert::class);}
 public function auditLogs(){return $this->hasMany(AuditLog::class);}
 public function licenses(){return $this->hasMany(\App\Modules\Licensing\Models\License::class);}
 public function subscriptions(){return $this->hasMany(\App\Modules\Subscriptions\Models\Subscription::class);}
}
