<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Evidence extends Model { protected $fillable=['incident_id','uploaded_by','file_name','file_path','mime_type','size']; public function incident(){return $this->belongsTo(Incident::class);} public function uploader(){return $this->belongsTo(User::class,'uploaded_by');} }
