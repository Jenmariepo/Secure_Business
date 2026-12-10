<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminLoginOrganizationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_login_returns_active_organizations_for_the_frontend_selector(): void
    {
        $active = Organization::create(['name' => 'Empresa activa', 'status' => 'active']);
        Organization::create(['name' => 'Empresa inactiva', 'status' => 'inactive']);
        $admin = User::create([
            'name' => 'Superadministrador',
            'email' => config('securebusiness.superadmin_email', 'admin@securebusiness.test'),
            'password' => 'ChangeMe-2026!',
            'status' => 'active',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $admin->email,
            'password' => 'ChangeMe-2026!',
        ])
            ->assertOk()
            ->assertJsonPath('organizations.0.id', $active->id)
            ->assertJsonCount(1, 'organizations')
            ->assertJsonStructure(['token', 'user', 'organizations']);
    }
}
