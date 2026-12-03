<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $suppliers = Supplier::where('organization_id', $org->id)
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return response()->json($suppliers);
    }

    public function store(Request $request, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:150'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'email'   => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes'   => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier = Supplier::create([
            'organization_id'     => $org->id,
            'name'                => $validated['name'],
            'phone'               => $validated['phone'] ?? null,
            'email'               => $validated['email'] ?? null,
            'address'             => $validated['address'] ?? null,
            'outstanding_balance' => '0.00',
            'currency'            => $org->currency ?? 'YER',
            'notes'               => $validated['notes'] ?? null,
            'is_active'           => true,
        ]);

        return response()->json(['data' => $supplier], 201);
    }

    public function show(Supplier $supplier, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($supplier->organization_id !== $org->id) {
            abort(403);
        }

        return response()->json(['data' => $supplier->load('purchases')]);
    }

    public function update(Request $request, Supplier $supplier, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($supplier->organization_id !== $org->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name'      => ['sometimes', 'string', 'max:150'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'address'   => ['nullable', 'string', 'max:500'],
            'notes'     => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $supplier->update($validated);

        return response()->json(['data' => $supplier->fresh()]);
    }
}
