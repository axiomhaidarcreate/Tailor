<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active organization from the authenticated user and
 * injects it into TenantContext. This middleware must run AFTER auth middleware.
 *
 * The organization_id is NEVER taken from the request body.
 * It is derived from the user's membership, validated on every request.
 */
class SetActiveTenant
{
    public function __construct(private TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        if ($user->isSuperAdmin()) {
            $organizationId = $this->resolveOrganizationId($request)
                ?? Organization::withoutGlobalScopes()->orderBy('id')->value('id');

            if ($organizationId) {
                $organization = Organization::withoutGlobalScopes()->find($organizationId);
                if ($organization) {
                    $this->tenantContext->setOrganization($organization);
                    if ($request->hasSession()) {
                        $request->session()->put('active_organization_id', $organization->id);
                    }
                }
            }

            return $next($request);
        }

        // Try to get org from route parameter or header
        $organizationId = $this->resolveOrganizationId($request);

        if (! $organizationId) {
            // Fallback: use the user's first organization
            $member = OrganizationMember::where('user_id', $user->id)->first();
            $organizationId = $member?->organization_id;
        }

        if (! $organizationId) {
            return $request->expectsJson()
                ? response()->json(['message' => 'No organization found for this user.'], 403)
                : abort(403, 'No organization found for this user.');
        }

        // Verify user actually belongs to this organization — anti-IDOR check
        $isMember = OrganizationMember::where('user_id', $user->id)
            ->where('organization_id', $organizationId)
            ->exists();

        if (! $isMember) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Access denied to this organization.'], 403)
                : abort(403, 'Access denied to this organization.');
        }

        $organization = Organization::withoutGlobalScopes()->find($organizationId);

        if (! $organization) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Organization not found.'], 404)
                : abort(404, 'Organization not found.');
        }

        $this->tenantContext->setOrganization($organization);

        if ($request->hasSession()) {
            $request->session()->put('active_organization_id', $organization->id);
        }

        return $next($request);
    }

    private function resolveOrganizationId(Request $request): ?int
    {
        if ($request->route('organization')) {
            $org = $request->route('organization');
            return is_object($org) ? $org->id : (int) $org;
        }

        if ($request->header('X-Organization-Id')) {
            return (int) $request->header('X-Organization-Id');
        }

        if ($request->hasSession() && $request->session()->has('active_organization_id')) {
            return (int) $request->session()->get('active_organization_id');
        }

        return null;
    }
}
