<?php
namespace App\Modules\Legal\Models;
use Illuminate\Database\Eloquent\Model;
class TermsDocument extends Model {
 protected $fillable=['version','title','content','status','effective_at','published_by'];
 protected function casts(): array{return ['effective_at'=>'datetime'];}
 public function acceptances(){return $this->hasMany(TermsAcceptance::class);}
 public function scopePublished($q){return $q->where('status','published')->where(fn($x)=>$x->whereNull('effective_at')->orWhere('effective_at','<=',now()));}
}
