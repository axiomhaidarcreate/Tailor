<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user, int $organizationId): bool
    {
        return $user->belongsToOrganization($organizationId)
            && $user->hasPermissionInOrganization('customers.view', $organizationId);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->belongsToOrganization($customer->organization_id)
            && $user->hasPermissionInOrganization('customers.view', $customer->organization_id);
    }

    public function create(User $user, int $organizationId): bool
    {
        return $user->belongsToOrganization($organizationId)
            && $user->hasPermissionInOrganization('customers.create', $organizationId);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->belongsToOrganization($customer->organization_id)
            && $user->hasPermissionInOrganization('customers.update', $customer->organization_id);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->belongsToOrganization($customer->organization_id)
            && $user->hasPermissionInOrganization('customers.delete', $customer->organization_id);
    }
}
