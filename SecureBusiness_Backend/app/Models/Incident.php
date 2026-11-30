<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Incident extends Model { protected $fillable=['organization_id','reported_by','assigned_to','title','description','category','severity','status','occurred_at','resolved_at']; protected $casts=['occurred_at'=>'datetime','resolved_at'=>'datetime']; public function organization(){return $this->belongsTo(Organization::class);} public function reporter(){return $this->belongsTo(User::class,'reported_by');} public function assignee(){return $this->belongsTo(User::class,'assigned_to');} public function evidences(){return $this->hasMany(Evidence::class);} public function assets(){return $this->belongsToMany(Asset::class);} public function history(){return $this->hasMany(IncidentHistory::class);} }
