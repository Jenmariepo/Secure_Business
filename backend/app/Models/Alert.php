<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Alert extends Model { protected $fillable=['organization_id','user_id','title','message','type','is_read','read_at']; protected $casts=['is_read'=>'boolean','read_at'=>'datetime']; public function organization(){return $this->belongsTo(Organization::class);} public function user(){return $this->belongsTo(User::class);} }
