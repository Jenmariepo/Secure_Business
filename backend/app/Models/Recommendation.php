<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Recommendation extends Model { protected $fillable=['organization_id','vulnerability_id','description','status','source']; public function organization(){return $this->belongsTo(Organization::class);} public function vulnerability(){return $this->belongsTo(Vulnerability::class);} }
