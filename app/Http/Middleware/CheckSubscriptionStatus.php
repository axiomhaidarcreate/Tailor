<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks that the organization has an active subscription.
 * Allows access to subscription/renewal endpoints even when expired.
 */
class CheckSubscriptionStatus
{
    public function __construct(private TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = request()->user();

        // Super Admin bypasses subscription checks
        if ($user?->isSuperAdmin()) {
            return $next($request);
        }

        $org = $this->tenantContext->getOrganization();

        if (! $org) {
            return $next($request);
        }

        $subscription = $org->subscription;

        // No subscription at all
        if (! $subscription) {
            return $this->subscriptionRequired($request);
        }

        // Allow renewal/subscription routes always
        if ($this->isSubscriptionRoute($request)) {
            return $next($request);
        }

        // Active / Trial: full access
        if (in_array($subscription->status, ['active', 'trial'])) {
            return $next($request);
        }

        // Grace period: read-only
        if ($subscription->status === 'grace') {
            if ($this->isMutatingRequest($request)) {
                return response()->json([
                    'message' => 'Your subscription has expired. Please renew to continue.',
                    'status'  => 'grace_period',
                ], 402);
            }
            return $next($request);
        }

        // Suspended / Expired: block
        if (in_array($subscription->status, ['expired', 'suspended', 'cancelled'])) {
            return $this->subscriptionRequired($request);
        }

        return $next($request);
    }

    private function subscriptionRequired(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'An active subscription is required.',
                'status'  => 'subscription_required',
            ], 402);
        }

        return redirect()->route('subscription.index')
            ->with('warning', __('subscription.required'));
    }

    private function isSubscriptionRoute(Request $request): bool
    {
        return $request->routeIs('subscription.*', 'api.v1.subscriptions.*');
    }

    private function isMutatingRequest(Request $request): bool
    {
        return in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE']);
    }
}
