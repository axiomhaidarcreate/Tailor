<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $inventoryService,
        private TenantContext $tenantContext
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = InventoryItem::with('branch:id,name')
            ->when($request->category,  fn ($q) => $q->where('category', $request->category))
            ->when($request->branch_id, fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->low_stock, fn ($q) => $q->whereRaw('quantity <= min_quantity'))
            ->when($request->search,    fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->paginate((int) ($request->per_page ?? 20));

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'name'         => 'required|string|max:150',
            'sku'          => 'nullable|string|max:50',
            'category'     => 'required|in:fabric,accessory,material,product',
            'unit'         => 'required|string|max:20',
            'quantity'     => 'required|numeric|min:0',
            'min_quantity' => 'nullable|numeric|min:0',
            'unit_cost'    => 'required|numeric|min:0',
            'currency'     => 'nullable|in:YER,SAR,USD',
            'branch_id'    => 'nullable|integer',
            'color'        => 'nullable|string|max:50',
            'description'  => 'nullable|string',
        ]);

        $item = InventoryItem::create(array_merge($data, ['organization_id' => $org->id]));

        return response()->json(['item' => $item], 201);
    }

    public function adjust(Request $request, int $itemId): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $item = InventoryItem::where('organization_id', $org->id)->findOrFail($itemId);
        $data = $request->validate([
            'type'     => 'required|in:in,out,adjustment,return',
            'quantity' => 'required|numeric|min:0.001',
            'notes'    => 'nullable|string|max:500',
        ]);

        $movement = $this->inventoryService->adjustStock(
            $item,
            $request->user(),
            $data['type'],
            (string) $data['quantity'],
            $data['notes'] ?? null
        );

        return response()->json(['movement' => $movement]);
    }

    public function transfer(Request $request, int $itemId): JsonResponse
    {
        $org    = $this->tenantContext->getOrganization();
        $item   = InventoryItem::where('organization_id', $org->id)->findOrFail($itemId);
        $data   = $request->validate([
            'target_branch_id' => 'required|integer',
            'quantity'         => 'required|numeric|min:0.001',
            'notes'            => 'nullable|string|max:500',
        ]);

        $branch = \App\Models\Branch::where('organization_id', $org->id)->findOrFail($data['target_branch_id']);
        $result = $this->inventoryService->transferBetweenBranches(
            $org, $item, $branch, $request->user(), (string) $data['quantity'], $data['notes'] ?? null
        );

        return response()->json($result);
    }

    public function movements(int $itemId): JsonResponse
    {
        $org      = $this->tenantContext->getOrganization();
        $item     = InventoryItem::where('organization_id', $org->id)->findOrFail($itemId);
        $movements = $item->movements()->with('createdBy:id,name')->latest()->paginate(20);

        return response()->json(['movements' => $movements]);
    }
}
