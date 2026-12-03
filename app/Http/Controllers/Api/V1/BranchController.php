<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Shop;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $branches = Branch::with('shop')
            ->where('organization_id', $org->id)
            ->when($request->shop_id, fn ($q) => $q->where('shop_id', $request->shop_id))
            ->latest()
            ->paginate(20);

        return response()->json($branches);
    }

    public function store(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $plan = $org->activeSubscription?->plan;
        if ($plan && $org->branches()->count() >= $plan->max_branches) {
            return response()->json([
                'message' => __('subscription.branch_limit_reached', ['max' => $plan->max_branches]),
            ], 422);
        }

        $validated = $request->validate([
            'shop_id' => ['required', 'integer'],
            'name'    => ['required', 'string', 'max:150'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'email'   => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $shop = Shop::where('organization_id', $org->id)->findOrFail($validated['shop_id']);

        $branch = Branch::create([
            'organization_id' => $org->id,
            'shop_id'         => $shop->id,
            'name'            => $validated['name'],
            'phone'           => $validated['phone'] ?? null,
            'email'           => $validated['email'] ?? null,
            'address'         => $validated['address'] ?? null,
            'is_active'       => true,
        ]);

        return response()->json(['data' => $branch->load('shop')], 201);
    }

    public function show(Branch $branch, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($branch->organization_id !== $org->id) {
            abort(403);
        }

        return response()->json(['data' => $branch->load('shop')]);
    }

    public function update(Request $request, Branch $branch, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($branch->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name'      => ['sometimes', 'string', 'max:150'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'address'   => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $branch->update($validated);

        return response()->json(['data' => $branch->fresh('shop')]);
    }

    public function destroy(Branch $branch, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($branch->organization_id !== $org->id) {
            abort(403);
        }

        $branch->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
