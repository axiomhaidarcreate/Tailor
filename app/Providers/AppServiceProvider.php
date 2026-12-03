<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Organization;
use App\Policies\CustomerPolicy;
use App\Policies\OrderPolicy;
use App\Policies\OrganizationPolicy;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Singleton so every service, scope, and middleware shares the same tenant context per request
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Organization::class, OrganizationPolicy::class);

        // Super Admin bypasses all Gate checks
        Gate::before(function ($user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
            return null;
        });

        // Organization-scoped permission check for @can() directives
        Gate::after(function ($user, string $ability, ?bool $result, array $arguments) {
            if ($result !== null) {
                return $result;
            }
            $orgId = app(TenantContext::class)->getOrganizationId();
            if ($orgId && str_contains($ability, '.')) {
                return $user->hasPermissionInOrganization($ability, $orgId);
            }
            return null;
        });
    }
}
