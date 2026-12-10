<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_returns_the_active_organization_role_and_permissions(): void
    {
        $organization = Organization::create(['name' => 'Empresa de prueba', 'status' => 'active']);
        $role = Role::create(['name' => 'analista_seguridad', 'description' => 'Analista']);
        $permission = Permission::create(['name' => 'incidents.view', 'description' => 'Consultar incidentes']);
        $role->permissions()->attach($permission);
        $user = User::create([
            'name' => 'Analista de prueba',
            'email' => 'analista@test.local',
            'password' => 'Password-Test-2026',
            'status' => 'active',
        ]);
        OrganizationUser::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);

        Sanctum::actingAs($user);

        $this->withHeader('X-Organization-ID', (string) $organization->id)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('organization.id', $organization->id)
            ->assertJsonPath('role', 'analista_seguridad')
            ->assertJsonPath('is_superadmin', false)
            ->assertJsonPath('permissions.0', 'incidents.view');
    }
}
