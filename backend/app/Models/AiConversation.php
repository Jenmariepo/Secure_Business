<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiConversation extends Model { protected $table='ai_conversations'; protected $fillable=['organization_id','user_id','title']; public function organization(){return $this->belongsTo(Organization::class);} public function user(){return $this->belongsTo(User::class);} public function messages(){return $this->hasMany(AiMessage::class,'conversation_id');} }
