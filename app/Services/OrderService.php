<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderService as OrderServiceModel;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Organization;
use App\Models\ProductionTask;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create a complete order with items, services, initial status history, and optional production task.
     */
    public function createOrder(Organization $org, User $creator, array $data): Order
    {
        return DB::transaction(function () use ($org, $creator, $data) {
            // Verify shop, branch, and customer belong to this organization (anti-IDOR)
            $shop     = Shop::where('organization_id', $org->id)->findOrFail($data['shop_id']);
            $branch   = Branch::where('organization_id', $org->id)->where('shop_id', $shop->id)->findOrFail($data['branch_id']);
            $customer = Customer::where('organization_id', $org->id)->findOrFail($data['customer_id']);

            $order = Order::create([
                'organization_id'        => $org->id,
                'shop_id'                => $shop->id,
                'branch_id'              => $branch->id,
                'customer_id'            => $customer->id,
                'assigned_tailor_id'     => $data['assigned_tailor_id'] ?? null,
                'created_by'             => $creator->id,
                'garment_type'           => $data['garment_type'] ?? null,
                'discount_amount'        => $data['discount_amount'] ?? 0,
                'tax_amount'             => $data['tax_amount'] ?? 0,
                'advance_paid'           => $data['advance_paid'] ?? 0,
                'currency'               => $org->currency,
                'current_status'         => 'new',
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes'                  => $data['notes'] ?? null,
                'fabric_notes'           => $data['fabric_notes'] ?? null,
            ]);

            foreach ($data['items'] ?? [] as $itemData) {
                $qty       = (int) ($itemData['quantity'] ?? 1);
                $unitPrice = (string) ($itemData['unit_price'] ?? '0.00');
                $discount  = (string) ($itemData['discount'] ?? '0.00');
                $lineTotal = bcsub(bcmul($unitPrice, (string) $qty, 2), $discount, 2);

                $item = OrderItem::create([
                    'order_id'                => $order->id,
                    'customer_measurement_id' => $itemData['customer_measurement_id'] ?? null,
                    'description'             => $itemData['description'],
                    'garment_type'            => $itemData['garment_type'] ?? $order->garment_type,
                    'quantity'                => $qty,
                    'unit_price'              => $unitPrice,
                    'discount'                => $discount,
                    'total_price'             => $lineTotal,
                    'notes'                   => $itemData['notes'] ?? null,
                ]);

                foreach ($itemData['services'] ?? [] as $srv) {
                    OrderServiceModel::create([
                        'order_id'      => $order->id,
                        'order_item_id' => $item->id,
                        'service_id'    => $srv['service_id'],
                        'price'         => $srv['price'],
                        'notes'         => $srv['notes'] ?? null,
                    ]);
                }
            }

            $order->load(['items', 'services']);
            $order->recalculateTotals();

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'changed_by'  => $creator->id,
                'from_status' => null,
                'to_status'   => 'new',
                'notes'       => 'Order created',
                'changed_at'  => now(),
            ]);

            if ($order->assigned_tailor_id) {
                ProductionTask::create([
                    'organization_id' => $org->id,
                    'order_id'        => $order->id,
                    'assigned_to'     => $order->assigned_tailor_id,
                    'assigned_by'     => $creator->id,
                    'task_type'       => 'sewing',
                    'priority'        => $data['priority'] ?? 'normal',
                    'status'          => 'pending',
                    'due_date'        => $order->expected_delivery_date,
                ]);
            }

            return $order->fresh(['items', 'services', 'customer', 'statusHistory']);
        });
    }

    /**
     * Transition an order to a new status with validation and audit history.
     */
    public function transitionStatus(Order $order, User $actor, string $toStatus, ?string $notes = null): Order
    {
        $validStatus = OrderStatus::where('organization_id', $order->organization_id)
            ->where('key', $toStatus)
            ->where('is_active', true)
            ->first();

        if (! $validStatus) {
            throw new \InvalidArgumentException("Invalid or inactive order status: {$toStatus}");
        }

        return DB::transaction(function () use ($order, $actor, $toStatus, $validStatus, $notes) {
            $fromStatus = $order->current_status;

            $updates = ['current_status' => $toStatus];
            if ($toStatus === 'delivered' && ! $order->actual_delivery_date) {
                $updates['actual_delivery_date'] = now()->toDateString();
            }

            $order->update($updates);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'changed_by'  => $actor->id,
                'from_status' => $fromStatus,
                'to_status'   => $toStatus,
                'notes'       => $notes,
                'changed_at'  => now(),
            ]);

            return $order->fresh('statusHistory');
        });
    }
}
