<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RiskAssessment extends Model { protected $fillable=['organization_id','vulnerability_id','probability','impact','score','preventive_measure','corrective_measure','assessed_by']; public function organization(){return $this->belongsTo(Organization::class);} public function vulnerability(){return $this->belongsTo(Vulnerability::class);} public function assessor(){return $this->belongsTo(User::class,'assessed_by');} }
