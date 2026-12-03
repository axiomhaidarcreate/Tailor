<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces dynamic RBAC permission checks on routes.
 * Usage in routes: ->middleware('permission:orders.create')
 */
class CheckPermission
{
    public function __construct(private TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (! $user) {
            return $this->unauthorized($request);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $orgId = $this->tenantContext->getOrganizationId();

        if (! $orgId || ! $user->hasPermissionInOrganization($permission, $orgId)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('auth.forbidden'),
                    'required_permission' => $permission,
                ], 403);
            }

            abort(403, __('auth.forbidden'));
        }

        return $next($request);
    }

    private function unauthorized(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        return redirect()->route('login');
    }
}
