<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_heartbeat_updates_live_asset_status(): void
    {
        $organization = Organization::create(['name' => 'Tenant monitoreo', 'status' => 'active']);
        $role = Role::create(['name' => 'admin_monitoreo', 'description' => 'Admin']);
        $role->permissions()->attach([
            Permission::create(['name' => 'assets.view', 'description' => 'Ver activos'])->id,
            Permission::create(['name' => 'assets.manage', 'description' => 'Gestionar activos'])->id,
        ]);
        $user = User::create([
            'name' => 'Admin monitoreo',
            'email' => 'monitor@test.local',
            'password' => 'Password-Test-2026',
            'status' => 'active',
        ]);
        OrganizationUser::create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        $asset = Asset::create(['organization_id' => $organization->id, 'name' => 'Servidor de prueba', 'type' => 'server', 'status' => 'active']);

        Sanctum::actingAs($user);
        $headers = ['X-Organization-ID' => (string) $organization->id];
        $installerToken = $this->withHeaders($headers)->postJson("/api/assets/{$asset->id}/monitoring/token")
            ->assertCreated()
            ->json('installer_token');
        $token = $this->postJson('/api/monitoring/claim', ['installer_token' => $installerToken])
            ->assertOk()
            ->json('token');

        $this->postJson('/api/monitoring/claim', ['installer_token' => $installerToken])->assertUnauthorized();

        $this->withHeaders(['Authorization' => "Bearer {$token}"])->postJson('/api/monitoring/heartbeat', [
            'hostname' => 'SERVER-TEST',
            'os' => 'Windows Server',
            'cpu_percent' => 34,
            'memory_percent' => 56,
            'disk_percent' => 72,
            'uptime_seconds' => 3600,
            'agent_version' => '1.0.0',
        ])->assertOk()->assertJsonPath('health', 'online');

        $this->withHeaders($headers)->getJson('/api/monitoring/assets')
            ->assertOk()
            ->assertJsonPath('0.asset_id', $asset->id)
            ->assertJsonPath('0.status', 'online')
            ->assertJsonPath('0.metrics.hostname', 'SERVER-TEST');
    }
}
