<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'status'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime', 'password'=>'hashed']; }

    public function organizations() { return $this->belongsToMany(Organization::class)->withPivot(['id','role_id'])->withTimestamps(); }
    public function memberships() { return $this->hasMany(OrganizationUser::class); }
    public function incidentsReported() { return $this->hasMany(Incident::class, 'reported_by'); }
    public function incidentsAssigned() { return $this->hasMany(Incident::class, 'assigned_to'); }
    public function alerts() { return $this->hasMany(Alert::class); }
    public function aiConversations() { return $this->hasMany(AiConversation::class); }
    public function hasGlobalRole(string $role): bool { return $this->email === config('securebusiness.superadmin_email', 'admin@securebusiness.test') && $role === 'superadministrador'; }
    public function hasPermissionIn(int $organizationId, string $permission): bool
    {
        if ($this->hasGlobalRole('superadministrador')) return true;
        return $this->memberships()->where('organization_id',$organizationId)->whereHas('role.permissions', fn($q)=>$q->where('permissions.name',$permission))->exists();
    }
}
