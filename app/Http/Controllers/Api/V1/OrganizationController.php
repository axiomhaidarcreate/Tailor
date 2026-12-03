<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use App\Services\OrganizationService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function __construct(
        private OrganizationService $organizationService,
        private TenantContext $tenantContext
    ) {}

    /** GET /api/v1/organizations — Super Admin: all | Owner: own */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            $orgs = Organization::withoutGlobalScopes()
                ->with(['owner:id,name,email', 'subscription.plan:id,name'])
                ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->when($request->status,  fn ($q) => $q->where('status', $request->status))
                ->latest()
                ->paginate(15);
        } else {
            $orgs = $user->organizations()
                ->with(['subscription.plan:id,name'])
                ->paginate(15);
        }

        return response()->json($orgs);
    }

    /** GET /api/v1/organizations/{org} */
    public function show(int $orgId): JsonResponse
    {
        $org = $this->resolveOrganization($orgId);

        return response()->json([
            'organization' => $org->load(['owner:id,name,email', 'subscription.plan', 'settings']),
        ]);
    }

    /** PUT /api/v1/organizations/{org} */
    public function update(Request $request, int $orgId): JsonResponse
    {
        $org = $this->resolveOrganization($orgId);

        $data = $request->validate([
            'name'     => 'sometimes|string|max:150',
            'phone'    => 'sometimes|nullable|string|max:20',
            'email'    => 'sometimes|nullable|email',
            'address'  => 'sometimes|nullable|string|max:255',
            'currency' => 'sometimes|in:YER,SAR,USD',
            'locale'   => 'sometimes|in:ar,en',
            'timezone' => 'sometimes|string|max:50',
        ]);

        $org->update($data);

        if (isset($data['currency']) || isset($data['locale'])) {
            $org->settings()->updateOrCreate(
                ['organization_id' => $org->id],
                array_filter([
                    'currency' => $data['currency'] ?? null,
                    'locale'   => $data['locale'] ?? null,
                ])
            );
        }

        return response()->json(['organization' => $org->fresh('settings')]);
    }

    /** GET /api/v1/organizations/{org}/stats */
    public function stats(int $orgId): JsonResponse
    {
        $org = $this->resolveOrganization($orgId);

        return response()->json([
            'shops_count'      => $org->shops()->count(),
            'branches_count'   => $org->branches()->count(),
            'employees_count'  => $org->employees()->count(),
            'customers_count'  => $org->customers()->count(),
            'orders_count'     => $org->orders()->count(),
            'subscription'     => $org->subscription ? [
                'status'      => $org->subscription->status,
                'expires_at'  => $org->subscription->expires_at,
                'days_left'   => $org->subscription->daysRemaining(),
                'plan'        => $org->subscription->plan->name ?? null,
            ] : null,
        ]);
    }

    private function resolveOrganization(int $orgId): Organization
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Organization::withoutGlobalScopes()->findOrFail($orgId);
        }

        // Anti-IDOR: verify user belongs to this org
        return $user->organizations()->findOrFail($orgId);
    }
}
