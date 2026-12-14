<?php

namespace Tests\Feature;

use App\Models\Organ;
use App\Models\OrganUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(string $name): array
    {
        $user = User::create([
            'name' => $name,
            'family' => 'Manager',
            'email' => strtolower($name) . '@example.test',
            'username' => strtolower($name),
            'password' => 'password123',
            'is_active' => true,
        ]);
        $organ = Organ::create(['name' => 'Organ ' . $name, 'manager_id' => $user->id]);
        $role = Role::create(['organ_id' => $organ->id, 'name' => 'Manager', 'slug' => 'manager']);
        $permission = Permission::firstOrCreate(['slug' => 'users.view'], ['name' => 'View users', 'group' => 'users']);
        $role->permissions()->sync([$permission->id]);
        OrganUser::create(['organ_id' => $organ->id, 'user_id' => $user->id, 'role_id' => $role->id]);

        return [$user, $organ, $role];
    }

    public function test_tenant_can_only_list_users_from_its_own_organization(): void
    {
        [$managerA, $organA] = $this->createTenant('TenantA');
        [$managerB] = $this->createTenant('TenantB');

        $response = $this->actingAs($managerA, 'sanctum')->getJson('/api/ar/v1/users');
        $response->assertOk();
        $response->assertJsonFragment(['email' => 'tenanta@example.test']);
        $response->assertJsonMissing(['email' => 'tenantb@example.test']);
    }

    public function test_tenant_cannot_read_user_from_another_organization_by_id(): void
    {
        [$managerA] = $this->createTenant('TenantA');
        [$managerB] = $this->createTenant('TenantB');

        $this->actingAs($managerA, 'sanctum')
            ->getJson('/api/ar/v1/users/' . $managerB->id)
            ->assertNotFound();
    }

    public function test_super_admin_can_list_users_across_organizations(): void
    {
        [$managerA] = $this->createTenant('TenantA');
        [$managerB] = $this->createTenant('TenantB');
        $superAdmin = User::create([
            'name' => 'Root',
            'family' => 'Admin',
            'email' => 'root@example.test',
            'username' => 'root',
            'password' => 'password123',
            'is_active' => true,
        ]);
        $superAdmin->is_super_admin = true;
        $superAdmin->save();

        $response = $this->actingAs($superAdmin, 'sanctum')->getJson('/api/ar/v1/users');
        $response->assertOk();
        $response->assertJsonFragment(['email' => $managerA->email]);
        $response->assertJsonFragment(['email' => $managerB->email]);
    }


    public function test_identical_role_slugs_can_have_different_permissions_per_organization(): void
    {
        [$managerA, $organA, $roleA] = $this->createTenant('TenantA');
        [$managerB, $organB, $roleB] = $this->createTenant('TenantB');

        $this->assertSame($roleA->slug, $roleB->slug);
        $roleB->permissions()->detach();

        $service = app(\App\Services\PermissionService::class);
        $this->assertTrue($service->allows($managerA, 'users.view'));
        $this->assertFalse($service->allows($managerB, 'users.view'));
        $this->assertNotSame($organA->id, $organB->id);
    }

    public function test_user_without_required_permission_is_forbidden(): void
    {
        [$manager] = $this->createTenant('TenantA');
        $role = $manager->organMembership->role;
        $role->permissions()->detach();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/ar/v1/users')
            ->assertForbidden();
    }
}
