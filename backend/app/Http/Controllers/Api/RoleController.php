<?php
namespace App\Http\Controllers\Api;
use App\Models\Role;use Illuminate\Http\Request;
class RoleController extends ApiController {public function index(){return Role::with('permissions:id,name,description')->get(['id','name','description']);}public function permissions(){return \App\Models\Permission::orderBy('name')->get(['id','name','description']);}}
