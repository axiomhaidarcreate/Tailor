<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Organization;
use App\Services\FinanceService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private \App\Services\OrderService $orderService,
        private TenantContext $tenantContext
    ) {}

    /** GET /api/v1/orders */
    public function index(Request $request): JsonResponse
    {
        $org    = $this->tenantContext->getOrganization();
        $user   = $request->user();
        $query  = Order::with(['customer:id,name,phone', 'branch:id,name', 'tailor:id,name'])
            ->when($request->status,   fn ($q) => $q->where('current_status', $request->status))
            ->when($request->customer_id, fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->branch_id,   fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->tailor_id,   fn ($q) => $q->where('assigned_tailor_id', $request->tailor_id))
            ->when($request->search,   fn ($q) => $q->where(fn ($s) =>
                $s->where('order_number', 'like', "%{$request->search}%")
                  ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$request->search}%"))
            ))
            ->when($request->from_date, fn ($q) => $q->whereDate('created_at', '>=', $request->from_date))
            ->when($request->to_date,   fn ($q) => $q->whereDate('created_at', '<=', $request->to_date))
            ->when(! $user->isSuperAdmin() && ! $user->hasPermissionInOrganization('production.view_all', $org->id),
                fn ($q) => $q->where('assigned_tailor_id', $user->id)
            )
            ->latest()
            ->paginate((int) ($request->per_page ?? 15));

        return response()->json($query);
    }

    /** POST /api/v1/orders */
    public function store(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $user = $request->user();

        $data = $request->validate([
            'customer_id'            => 'required|integer',
            'shop_id'                => 'required|integer',
            'branch_id'              => 'required|integer',
            'assigned_tailor_id'     => 'nullable|integer',
            'garment_type'           => 'nullable|string|max:50',
            'discount_amount'        => 'nullable|numeric|min:0',
            'tax_amount'             => 'nullable|numeric|min:0',
            'advance_paid'           => 'nullable|numeric|min:0',
            'expected_delivery_date' => 'nullable|date|after:today',
            'notes'                  => 'nullable|string',
            'fabric_notes'           => 'nullable|string',
            'priority'               => 'nullable|in:low,normal,high,urgent',
            'items'                  => 'required|array|min:1',
            'items.*.description'             => 'required|string|max:255',
            'items.*.quantity'                => 'required|integer|min:1',
            'items.*.unit_price'              => 'required|numeric|min:0',
            'items.*.discount'                => 'nullable|numeric|min:0',
            'items.*.garment_type'            => 'nullable|string|max:50',
            'items.*.customer_measurement_id' => 'nullable|integer',
            'items.*.notes'                   => 'nullable|string',
            'items.*.services'                => 'nullable|array',
            'items.*.services.*.service_id'   => 'required|integer',
            'items.*.services.*.price'        => 'required|numeric|min:0',
            'items.*.services.*.notes'        => 'nullable|string',
        ]);

        $order = $this->orderService->createOrder($org, $user, $data);

        return response()->json(['order' => $order], 201);
    }

    /** GET /api/v1/orders/{order} */
    public function show(int $orderId): JsonResponse
    {
        $order = $this->findOrder($orderId);

        $order->load([
            'customer', 'shop', 'branch', 'tailor:id,name',
            'items.measurement.values.field',
            'items.services.service',
            'statusHistory.changedBy:id,name',
            'productionTasks.assignee:id,name',
            'attachments',
        ]);

        return response()->json(['order' => $order]);
    }

    /** PUT /api/v1/orders/{order} */
    public function update(Request $request, int $orderId): JsonResponse
    {
        $order = $this->findOrder($orderId);

        if (in_array($order->current_status, ['delivered', 'cancelled'])) {
            return response()->json(['message' => 'Cannot update a closed order.'], 422);
        }

        $data = $request->validate([
            'assigned_tailor_id'     => 'nullable|integer',
            'expected_delivery_date' => 'nullable|date',
            'notes'                  => 'nullable|string',
            'fabric_notes'           => 'nullable|string',
            'discount_amount'        => 'nullable|numeric|min:0',
            'tax_amount'             => 'nullable|numeric|min:0',
        ]);

        $order->update($data);
        $order->recalculateTotals();

        return response()->json(['order' => $order->fresh()]);
    }

    /** POST /api/v1/orders/{order}/status */
    public function updateStatus(Request $request, int $orderId): JsonResponse
    {
        $order = $this->findOrder($orderId);
        $data  = $request->validate([
            'status' => 'required|string',
            'notes'  => 'nullable|string',
        ]);

        $order = $this->orderService->transitionStatus($order, $request->user(), $data['status'], $data['notes'] ?? null);

        return response()->json(['order' => $order]);
    }

    /** GET /api/v1/orders/{order}/history */
    public function history(int $orderId): JsonResponse
    {
        $order = $this->findOrder($orderId);

        return response()->json([
            'history' => $order->statusHistory()->with('changedBy:id,name')->get(),
        ]);
    }

    private function findOrder(int $orderId): Order
    {
        return Order::with([])->findOrFail($orderId);
    }
}
