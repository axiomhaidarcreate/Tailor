<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password',
        'locale', 'timezone', 'avatar',
        'is_super_admin', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_super_admin'    => 'boolean',
            'is_active'         => 'boolean',
        ];
    }

    // ─── Relationships ───────────────────────────────────────────────────────

    public function ownedOrganizations()
    {
        return $this->hasMany(Organization::class, 'owner_id');
    }

    public function organizationMemberships()
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('is_owner', 'joined_at')
            ->withTimestamps();
    }

    public function assignedRoles()
    {
        return $this->hasMany(ModelRole::class, 'model_id')
            ->where('model_type', self::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function belongsToOrganization(int $organizationId): bool
    {
        return $this->organizationMemberships()
            ->where('organization_id', $organizationId)
            ->exists();
    }

    public function hasPermissionInOrganization(string $permission, int $organizationId, ?int $shopId = null, ?int $branchId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Organization owner has all organization-level permissions (except platform-only subscription management)
        $isOwner = $this->organizationMemberships()
            ->where('organization_id', $organizationId)
            ->where('is_owner', true)
            ->exists();

        if ($isOwner && ! str_starts_with($permission, 'subscriptions.approve') && $permission !== 'subscriptions.manage') {
            return true;
        }

        // Explicit deny check in model_permissions
        $denied = \Illuminate\Support\Facades\DB::table('model_permissions')
            ->join('permissions', 'permissions.id', '=', 'model_permissions.permission_id')
            ->where('model_permissions.model_type', self::class)
            ->where('model_permissions.model_id', $this->id)
            ->where('model_permissions.organization_id', $organizationId)
            ->where('permissions.name', $permission)
            ->where('model_permissions.is_denied', true)
            ->exists();

        if ($denied) {
            return false;
        }

        // Get matching scoped role IDs for this user in this organization
        $roleIds = ModelRole::where('model_type', self::class)
            ->where('model_id', $this->id)
            ->where('organization_id', $organizationId)
            ->when($shopId !== null, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('shop_id')->orWhere('shop_id', $shopId)))
            ->when($branchId !== null, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->pluck('role_id');

        if ($roleIds->isEmpty()) {
            return false;
        }

        return Permission::whereHas('roles', fn ($q) => $q->whereIn('roles.id', $roleIds))
            ->where('name', $permission)
            ->exists();
    }

    public function getPermissionsInOrganization(int $organizationId): array
    {
        if ($this->isSuperAdmin()) {
            return Permission::pluck('name')->all();
        }

        $isOwner = $this->organizationMemberships()
            ->where('organization_id', $organizationId)
            ->where('is_owner', true)
            ->exists();

        if ($isOwner) {
            return Permission::whereNotIn('name', ['subscriptions.manage', 'subscriptions.approve_payment'])
                ->pluck('name')
                ->all();
        }

        $roleIds = ModelRole::where('model_type', self::class)
            ->where('model_id', $this->id)
            ->where('organization_id', $organizationId)
            ->pluck('role_id');

        return Permission::whereHas('roles', fn ($q) => $q->whereIn('roles.id', $roleIds))
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }
}
