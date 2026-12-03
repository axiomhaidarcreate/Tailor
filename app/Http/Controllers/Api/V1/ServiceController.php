<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $services = Service::with('prices')
            ->where('organization_id', $org->id)
            ->orderBy('name_ar')
            ->paginate(30);

        return response()->json($services);
    }

    public function store(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $validated = $request->validate([
            'name_ar'     => ['required', 'string', 'max:150'],
            'name_en'     => ['nullable', 'string', 'max:150'],
            'category'    => ['nullable', 'string', 'max:80'],
            'base_price'  => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        $service = Service::create([
            'organization_id' => $org->id,
            'name_ar'         => $validated['name_ar'],
            'name_en'         => $validated['name_en'] ?? null,
            'category'        => $validated['category'] ?? 'tailoring',
            'base_price'      => $validated['base_price'],
            'currency'        => $org->currency ?? 'YER',
            'description'     => $validated['description'] ?? null,
            'is_active'       => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $service], 201);
    }

    public function update(Request $request, Service $service, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($service->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name_ar'     => ['sometimes', 'string', 'max:150'],
            'name_en'     => ['nullable', 'string', 'max:150'],
            'category'    => ['nullable', 'string', 'max:80'],
            'base_price'  => ['sometimes', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        $service->update($validated);

        return response()->json(['data' => $service->fresh('prices')]);
    }

    public function setPrice(Request $request, Service $service, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($service->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'branch_id'    => ['nullable', 'integer'],
            'garment_type' => ['nullable', 'string', 'max:80'],
            'price'        => ['required', 'numeric', 'min:0'],
        ]);

        $price = ServicePrice::updateOrCreate(
            [
                'service_id'   => $service->id,
                'branch_id'    => $validated['branch_id'] ?? null,
                'garment_type' => $validated['garment_type'] ?? null,
            ],
            [
                'price' => $validated['price'],
            ]
        );

        return response()->json(['data' => $price], 201);
    }
}
