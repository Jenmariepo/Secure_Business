<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IncidentHistory extends Model { protected $fillable=['incident_id','user_id','previous_status','new_status','comments']; public function incident(){return $this->belongsTo(Incident::class);} public function user(){return $this->belongsTo(User::class);} }
