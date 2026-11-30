<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request;
class CheckPermission { public function handle(Request $request, Closure $next, string $permission) { $org=$request->attributes->get('activeOrganization'); if(!$org || !$request->user()->hasPermissionIn($org->id,$permission)) return response()->json(['message'=>'No tiene permiso para realizar esta acción.'],403); return $next($request); } }
