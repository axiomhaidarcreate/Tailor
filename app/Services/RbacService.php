<?php

namespace App\Services;

use App\Models\ModelRole;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RbacService
{
    private const PLATFORM_ONLY_PERMISSIONS = [
        'subscriptions.manage',
        'subscriptions.approve_payment',
    ];

    /**
     * Create a custom role inside an organization with privilege escalation protection.
     */
    public function createRole(User $actor, Organization $org, array $data, array $permissionNames = []): Role
    {
        $this->assertCanGrantPermissions($actor, $org, $permissionNames);

        return DB::transaction(function () use ($org, $data, $permissionNames) {
            $role = Role::create([
                'organization_id' => $org->id,
                'name'            => $data['name'],
                'guard_name'      => 'web',
                'description'     => $data['description'] ?? null,
                'is_system'       => false,
            ]);

            if (! empty($permissionNames)) {
                $role->syncPermissions($permissionNames);
            }

            return $role->load('permissions');
        });
    }

    /**
     * Update a role and its permissions with privilege escalation protection.
     */
    public function updateRole(User $actor, Role $role, Organization $org, array $data, ?array $permissionNames = null): Role
    {
        if ($role->organization_id !== $org->id) {
            throw new AuthorizationException('Role does not belong to this organization.');
        }

        if ($permissionNames !== null) {
            $this->assertCanGrantPermissions($actor, $org, $permissionNames);
        }

        return DB::transaction(function () use ($role, $data, $permissionNames) {
            $role->update([
                'name'        => $data['name'] ?? $role->name,
                'description' => $data['description'] ?? $role->description,
            ]);

            if ($permissionNames !== null) {
                $role->syncPermissions($permissionNames);
            }

            return $role->load('permissions');
        });
    }

    /**
     * Safely delete a custom role only if not a system role and not assigned.
     */
    public function deleteRole(Role $role, Organization $org): void
    {
        if ($role->organization_id !== $org->id) {
            throw new AuthorizationException('Role does not belong to this organization.');
        }

        if ($role->is_system) {
            throw new \DomainException('System roles cannot be deleted.');
        }

        if ($role->modelRoles()->exists()) {
            throw new \DomainException('Cannot delete a role currently assigned to employees.');
        }

        $role->delete();
    }

    /**
     * Assign a role to a user scoped to organization, optional shop, optional branch.
     */
    public function assignRoleToUser(
        User $actor,
        User $target,
        Role $role,
        Organization $org,
        ?int $shopId = null,
        ?int $branchId = null
    ): ModelRole {
        if ($role->organization_id !== $org->id) {
            throw new AuthorizationException('Role does not belong to this organization.');
        }

        $rolePermissions = $role->permissions()->pluck('name')->all();
        $this->assertCanGrantPermissions($actor, $org, $rolePermissions);

        return ModelRole::firstOrCreate([
            'role_id'         => $role->id,
            'model_type'      => User::class,
            'model_id'        => $target->id,
            'organization_id' => $org->id,
            'shop_id'         => $shopId,
            'branch_id'       => $branchId,
        ]);
    }

    /**
     * Prevent privilege escalation:
     * 1. Non-super-admins can NEVER grant platform-level permissions.
     * 2. An actor can NEVER grant permissions they do not possess themselves.
     */
    public function assertCanGrantPermissions(User $actor, Organization $org, array $permissionNames): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        foreach ($permissionNames as $perm) {
            if (in_array($perm, self::PLATFORM_ONLY_PERMISSIONS, true)) {
                throw new AuthorizationException("Cannot grant platform-level permission: {$perm}");
            }

            if (! $actor->hasPermissionInOrganization($perm, $org->id)) {
                throw new AuthorizationException("Privilege escalation blocked: you do not hold permission '{$perm}'.");
            }
        }
    }
}
