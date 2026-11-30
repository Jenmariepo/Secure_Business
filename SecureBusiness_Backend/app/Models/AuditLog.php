<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model { public $timestamps=false; protected $fillable=['organization_id','user_id','action','entity_type','entity_id','details','created_at']; protected $casts=['details'=>'array','created_at'=>'datetime']; public function organization(){return $this->belongsTo(Organization::class);} public function user(){return $this->belongsTo(User::class);} }
