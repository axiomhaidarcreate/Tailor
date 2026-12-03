<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->belongsToOrganization($organization->id);
    }

    public function update(User $user, Organization $organization): bool
    {
        return $organization->owner_id === $user->id
            || $user->hasPermissionInOrganization('organizations.update', $organization->id);
    }

    public function manageSettings(User $user, Organization $organization): bool
    {
        return $organization->owner_id === $user->id
            || $user->hasPermissionInOrganization('settings.manage', $organization->id);
    }

    public function manageSubscriptions(User $user, Organization $organization): bool
    {
        return $organization->owner_id === $user->id;
    }
}
