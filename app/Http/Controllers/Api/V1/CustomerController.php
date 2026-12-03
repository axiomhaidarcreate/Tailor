<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $customers = Customer::with(['shop:id,name'])
            ->when($request->search, fn ($q) => $q->where(fn ($s) =>
                $s->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
            ))
            ->when($request->shop_id, fn ($q) => $q->where('shop_id', $request->shop_id))
            ->withCount('orders')
            ->withSum('orders as total_orders_amount', 'total_amount')
            ->latest()
            ->paginate((int) ($request->per_page ?? 15));

        return response()->json($customers);
    }

    public function store(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'name'            => 'required|string|max:150',
            'phone'           => 'required|string|max:20',
            'phone_secondary' => 'nullable|string|max:20',
            'email'           => 'nullable|email',
            'address'         => 'nullable|string|max:255',
            'gender'          => 'nullable|in:male,female',
            'birth_date'      => 'nullable|date',
            'notes'           => 'nullable|string',
            'shop_id'         => 'nullable|integer',
        ]);

        $customer = Customer::create(array_merge($data, ['organization_id' => $org->id]));

        return response()->json(['customer' => $customer], 201);
    }

    public function show(int $customerId): JsonResponse
    {
        $customer = Customer::findOrFail($customerId);
        $customer->load([
            'orders' => fn ($q) => $q->select('id','order_number','current_status','total_amount','advance_paid','remaining_balance','created_at')->latest()->limit(10),
            'measurements.template:id,name_ar,name_en',
        ]);

        return response()->json(['customer' => $customer]);
    }

    public function update(Request $request, int $customerId): JsonResponse
    {
        $customer = Customer::findOrFail($customerId);
        $data     = $request->validate([
            'name'            => 'sometimes|string|max:150',
            'phone'           => 'sometimes|string|max:20',
            'phone_secondary' => 'nullable|string|max:20',
            'email'           => 'nullable|email',
            'address'         => 'nullable|string|max:255',
            'gender'          => 'nullable|in:male,female',
            'birth_date'      => 'nullable|date',
            'notes'           => 'nullable|string',
        ]);

        $customer->update($data);

        return response()->json(['customer' => $customer->fresh()]);
    }

    public function destroy(int $customerId): JsonResponse
    {
        $customer = Customer::findOrFail($customerId);

        if ($customer->orders()->whereNotIn('current_status', ['delivered', 'cancelled'])->exists()) {
            return response()->json(['message' => 'Cannot delete customer with active orders.'], 422);
        }

        $customer->delete();

        return response()->json(['message' => 'Customer archived successfully.']);
    }

    public function timeline(int $customerId): JsonResponse
    {
        $customer = Customer::findOrFail($customerId);

        $orders   = $customer->orders()->select('id','order_number','current_status','total_amount','created_at')->latest()->get();
        $payments = $customer->transactions()->select('id','type','amount','transaction_date','description')->latest()->get();

        return response()->json([
            'customer' => $customer->only('id', 'name', 'phone', 'outstanding_balance'),
            'orders'   => $orders,
            'payments' => $payments,
        ]);
    }
}
