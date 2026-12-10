<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Asset extends Model { protected $fillable=['organization_id','department_id','name','type','serial_number','status','technical_details','assigned_to']; protected $casts=['technical_details'=>'array']; public function organization(){return $this->belongsTo(Organization::class);} public function department(){return $this->belongsTo(Department::class);} public function assignee(){return $this->belongsTo(User::class,'assigned_to');} public function incidents(){return $this->belongsToMany(Incident::class);} public function vulnerabilities(){return $this->hasMany(Vulnerability::class);} public function monitoring(){return $this->hasOne(AssetMonitoring::class);} }
