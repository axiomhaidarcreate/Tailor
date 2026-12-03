<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();

        $purchases = Purchase::with(['supplier', 'items'])
            ->where('organization_id', $org->id)
            ->latest()
            ->paginate(20);

        return response()->json($purchases);
    }

    public function store(Request $request, TenantContext $tenant, InventoryService $inventory): JsonResponse
    {
        $org = $tenant->getOrganization();

        $validated = $request->validate([
            'supplier_id'          => ['required', 'integer'],
            'purchase_date'        => ['required', 'date'],
            'paid_amount'          => ['nullable', 'numeric', 'min:0'],
            'notes'                => ['nullable', 'string', 'max:500'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['nullable', 'integer'],
            'items.*.description'  => ['required', 'string', 'max:255'],
            'items.*.quantity'     => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost'    => ['required', 'numeric', 'min:0'],
        ]);

        $supplier = Supplier::where('organization_id', $org->id)->findOrFail($validated['supplier_id']);

        $purchase = DB::transaction(function () use ($validated, $org, $supplier, $request, $inventory) {
            $totalAmount = '0.00';
            foreach ($validated['items'] as $item) {
                $lineTotal = bcmul((string) $item['quantity'], (string) $item['unit_cost'], 2);
                $totalAmount = bcadd($totalAmount, $lineTotal, 2);
            }

            $paidAmount = number_format((float) ($validated['paid_amount'] ?? 0), 2, '.', '');
            $remainingAmount = bcsub($totalAmount, $paidAmount, 2);
            if (bccomp($remainingAmount, '0.00', 2) < 0) {
                $remainingAmount = '0.00';
            }

            $purchase = Purchase::create([
                'organization_id'  => $org->id,
                'supplier_id'      => $supplier->id,
                'created_by'       => $request->user()->id,
                'purchase_number'  => 'PO-' . now()->format('Ymd') . '-' . str_pad((string) (Purchase::where('organization_id', $org->id)->count() + 1), 4, '0', STR_PAD_LEFT),
                'total_amount'     => $totalAmount,
                'paid_amount'      => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'currency'         => $org->currency ?? 'YER',
                'purchase_date'    => $validated['purchase_date'],
                'status'           => bccomp($remainingAmount, '0.00', 2) === 0 ? 'paid' : 'partial',
                'notes'            => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $lineTotal = bcmul((string) $itemData['quantity'], (string) $itemData['unit_cost'], 2);
                PurchaseItem::create([
                    'purchase_id'       => $purchase->id,
                    'inventory_item_id' => $itemData['inventory_item_id'] ?? null,
                    'description'       => $itemData['description'],
                    'quantity'          => $itemData['quantity'],
                    'unit_cost'         => $itemData['unit_cost'],
                    'total_cost'        => $lineTotal,
                ]);

                if (!empty($itemData['inventory_item_id'])) {
                    $invItem = InventoryItem::where('organization_id', $org->id)
                        ->find($itemData['inventory_item_id']);
                    if ($invItem) {
                        $inventory->adjustStock($request->user(), $invItem, [
                            'type'     => 'in',
                            'quantity' => $itemData['quantity'],
                            'reason'   => "Purchase #{$purchase->purchase_number}",
                        ]);
                    }
                }
            }

            if (bccomp($remainingAmount, '0.00', 2) > 0) {
                $supplier->update([
                    'outstanding_balance' => bcadd((string) $supplier->outstanding_balance, $remainingAmount, 2),
                ]);
            }

            return $purchase;
        });

        return response()->json(['data' => $purchase->load(['supplier', 'items'])], 201);
    }

    public function show(Purchase $purchase, TenantContext $tenant): JsonResponse
    {
        $org = $tenant->getOrganization();
        if ($purchase->organization_id !== $org->id) {
            abort(403);
        }

        return response()->json(['data' => $purchase->load(['supplier', 'items'])]);
    }
}
