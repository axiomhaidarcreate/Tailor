<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $shops = Shop::withCount('branches')
            ->where('organization_id', $org->id)
            ->latest()
            ->paginate(20);

        return response()->json($shops);
    }

    public function store(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $plan = $org->activeSubscription?->plan;
        if ($plan && $org->shops()->count() >= $plan->max_shops) {
            return response()->json([
                'message' => __('subscription.shop_limit_reached', ['max' => $plan->max_shops]),
            ], 422);
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:150'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'email'   => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $shop = Shop::create([
            'organization_id' => $org->id,
            'name'            => $validated['name'],
            'phone'           => $validated['phone'] ?? null,
            'email'           => $validated['email'] ?? null,
            'address'         => $validated['address'] ?? null,
            'is_active'       => true,
        ]);

        return response()->json(['data' => $shop], 201);
    }

    public function show(Shop $shop, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($shop->organization_id !== $org->id) {
            abort(403);
        }

        return response()->json(['data' => $shop->load('branches')]);
    }

    public function update(Request $request, Shop $shop, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($shop->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name'      => ['sometimes', 'string', 'max:150'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'address'   => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $shop->update($validated);

        return response()->json(['data' => $shop->fresh()]);
    }

    public function destroy(Shop $shop, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($shop->organization_id !== $org->id) {
            abort(403);
        }

        $shop->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
