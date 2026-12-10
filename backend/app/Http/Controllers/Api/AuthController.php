<?php

namespace App\Http\Controllers\Api;

use App\Models\Organization;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:10|confirmed',
        ]);

        $user = User::create([...$data, 'password' => Hash::make($data['password']), 'status' => 'active']);

        return response()->json(['user' => $user, 'token' => $user->createToken('securebusiness')->plainTextToken], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password) || $user->status !== 'active') {
            return response()->json(['message' => 'Credenciales incorrectas o cuenta inactiva.'], 422);
        }

        $organizations = $user->hasGlobalRole('superadministrador')
            ? Organization::where('status', 'active')->orderBy('name')->get()
            : $user->organizations()->where('status', 'active')->orderBy('name')->get();

        return response()->json(['user' => $user, 'organizations' => $organizations, 'token' => $user->createToken('securebusiness')->plainTextToken]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $organization = $request->attributes->get('activeOrganization');
        $isSuperadmin = $user->hasGlobalRole('superadministrador');
        $membership = $isSuperadmin ? null : $user->memberships()
            ->where('organization_id', $organization->id)
            ->with('role.permissions')
            ->first();
        $permissions = $isSuperadmin
            ? \App\Models\Permission::orderBy('name')->pluck('name')->values()
            : ($membership?->role?->permissions?->pluck('name')->values() ?? collect());

        return response()->json([
            'user' => $user,
            'organization' => $organization,
            'role' => $isSuperadmin ? 'superadministrador' : $membership?->role?->name,
            'is_superadmin' => $isSuperadmin,
            'permissions' => $permissions,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));
        $message = 'Si el correo está asociado a una cuenta, se generó un enlace de recuperación.';
        if (config('mail.default') === 'log') {
            $message .= ' En este entorno local, revisa storage/logs/laravel.log; configura SMTP para recibirlo por correo.';
        }

        return response()->json(['message' => $message]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate(['email' => 'required|email', 'token' => 'required', 'password' => 'required|min:10|confirmed']);
        $status = Password::reset($request->only('email', 'token', 'password', 'password_confirmation'), function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });
        return response()->json(['message' => __($status)], $status === Password::PASSWORD_RESET ? 200 : 422);
    }
}
