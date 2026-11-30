<?php
namespace App\Modules\Legal\Models;
use Illuminate\Database\Eloquent\Model;
class TermsAcceptance extends Model {
 protected $fillable=['terms_document_id','user_id','organization_id','ip_address','user_agent','accepted_at'];
 protected function casts(): array{return ['accepted_at'=>'datetime'];}
 public function document(){return $this->belongsTo(TermsDocument::class,'terms_document_id');}
}
