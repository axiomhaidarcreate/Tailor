<?php

namespace App\Traits;

use App\Scopes\TenantScope;

/**
 * Auto-applies organization_id global scope to all models using this trait.
 * Models MUST have an organization_id column.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            if (empty($model->organization_id)) {
                $tenantId = app(\App\Services\TenantContext::class)->getOrganizationId();
                if ($tenantId) {
                    $model->organization_id = $tenantId;
                }
            }
        });
    }
}
