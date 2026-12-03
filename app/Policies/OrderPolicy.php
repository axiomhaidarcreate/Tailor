<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user, int $organizationId): bool
    {
        return $user->belongsToOrganization($organizationId)
            && $user->hasPermissionInOrganization('orders.view', $organizationId);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->belongsToOrganization($order->organization_id)
            && $user->hasPermissionInOrganization('orders.view', $order->organization_id, $order->shop_id, $order->branch_id);
    }

    public function create(User $user, int $organizationId, ?int $shopId = null, ?int $branchId = null): bool
    {
        return $user->belongsToOrganization($organizationId)
            && $user->hasPermissionInOrganization('orders.create', $organizationId, $shopId, $branchId);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->belongsToOrganization($order->organization_id)
            && $user->hasPermissionInOrganization('orders.update', $order->organization_id, $order->shop_id, $order->branch_id);
    }

    public function approve(User $user, Order $order): bool
    {
        return $user->belongsToOrganization($order->organization_id)
            && $user->hasPermissionInOrganization('orders.approve', $order->organization_id, $order->shop_id, $order->branch_id);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->belongsToOrganization($order->organization_id)
            && $user->hasPermissionInOrganization('orders.delete', $order->organization_id, $order->shop_id, $order->branch_id);
    }
}
