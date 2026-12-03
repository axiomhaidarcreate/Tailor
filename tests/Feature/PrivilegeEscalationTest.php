<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\OrganizationService;
use App\Services\RbacService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivilegeEscalationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Organization $org;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $orgService = app(OrganizationService::class);
        $this->owner = User::factory()->create(['email' => 'owner@rbac.test']);
        $this->org   = $orgService->createOrganization($this->owner, ['name' => 'RBAC Org']);

        $this->employee = User::factory()->create(['email' => 'emp@rbac.test']);
        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id'         => $this->employee->id,
            'is_owner'        => false,
            'joined_at'       => now(),
        ]);

        // Give employee a limited role (only orders.view)
        $limitedRole = Role::create([
            'organization_id' => $this->org->id,
            'name'            => 'Limited Tailor',
            'slug'            => 'limited-tailor',
            'is_system'       => false,
        ]);
        $viewOrders = Permission::where('name', 'orders.view')->firstOrFail();
        $limitedRole->permissions()->attach($viewOrders->id);

        app(RbacService::class)->assignRoleToUser($this->owner, $this->employee, $limitedRole, $this->org);
    }

    public function test_employee_cannot_create_role_with_permissions_they_do_not_hold(): void
    {
        $rbac = app(RbacService::class);

        $this->expectException(AuthorizationException::class);

        $rbac->createRole($this->employee, $this->org, [
            'name' => 'Escalated Role',
        ], ['orders.delete']);
    }

    public function test_org_owner_cannot_access_super_admin_endpoints(): void
    {
        $token = $this->owner->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/subscriptions/pending')
            ->assertStatus(403);
    }

    public function test_employee_without_permission_gets_403_on_protected_endpoint(): void
    {
        $token = $this->employee->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->withHeader('X-Organization-ID', $this->org->id)
            ->postJson('/api/v1/customers', ['name' => 'Unauthorized'])
            ->assertStatus(403);
    }
}
