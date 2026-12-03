<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Global scope that restricts queries to the authenticated user's organization.
 * Super Admin bypasses this scope automatically.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        // Super Admin sees everything
        if ($user && $user->isSuperAdmin()) {
            return;
        }

        $tenantContext = app(\App\Services\TenantContext::class);
        $organizationId = $tenantContext->getOrganizationId();

        if ($organizationId) {
            $builder->where($model->getTable() . '.organization_id', $organizationId);
        }
    }
}
