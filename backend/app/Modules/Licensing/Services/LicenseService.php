<?php
namespace App\Modules\Licensing\Services;
use App\Modules\Licensing\Models\License;
use Illuminate\Support\Str;
class LicenseService {
 public function issue(int $organizationId, array $data, ?int $issuerId=null): array {
  $plain='SB-'.strtoupper(Str::random(5)).'-'.strtoupper(Str::random(5)).'-'.strtoupper(Str::random(5));
  $license=License::create(['organization_id'=>$organizationId,'license_key_hash'=>hash('sha256',$plain),'license_key_prefix'=>substr($plain,0,8),'type'=>$data['type']??'standard','status'=>$data['status']??'active','seats_limit'=>$data['seats_limit']??5,'features'=>$data['features']??[],'starts_at'=>$data['starts_at']??now(),'expires_at'=>$data['expires_at']??null,'issued_by'=>$issuerId,'notes'=>$data['notes']??null]);
  return [$license,$plain];
 }
}
