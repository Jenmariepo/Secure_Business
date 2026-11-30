<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller; use Illuminate\Http\Request; use Illuminate\Database\Eloquent\Model;
abstract class ApiController extends Controller { protected function org(Request $r): int { return (int)$r->attributes->get('activeOrganization')->id; } protected function scoped(Model $model, Request $r) { return $model->newQuery()->where('organization_id',$this->org($r)); } }
