<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToTenant;
use App\Traits\HasAuditLog;

class Order extends Model
{
    use SoftDeletes, BelongsToTenant, HasAuditLog;

    protected $fillable = [
        'organization_id', 'shop_id', 'branch_id', 'customer_id',
        'assigned_tailor_id', 'created_by', 'order_number',
        'garment_type', 'subtotal', 'discount_amount', 'tax_amount',
        'total_amount', 'advance_paid', 'remaining_balance', 'currency',
        'current_status', 'expected_delivery_date', 'actual_delivery_date',
        'notes', 'fabric_notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_delivery_date' => 'date',
            'actual_delivery_date'   => 'date',
            'subtotal'               => 'decimal:2',
            'discount_amount'        => 'decimal:2',
            'tax_amount'             => 'decimal:2',
            'total_amount'           => 'decimal:2',
            'advance_paid'           => 'decimal:2',
            'remaining_balance'      => 'decimal:2',
        ];
    }

    // ─── Relationships ───────────────────────────────────────────────────────

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function tailor()
    {
        return $this->belongsTo(User::class, 'assigned_tailor_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function services()
    {
        return $this->hasMany(OrderService::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('changed_at');
    }

    public function productionTasks()
    {
        return $this->hasMany(ProductionTask::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function isDelivered(): bool
    {
        return $this->current_status === 'delivered';
    }

    public function isCancelled(): bool
    {
        return $this->current_status === 'cancelled';
    }

    public function isLate(): bool
    {
        return $this->expected_delivery_date
            && $this->expected_delivery_date->isPast()
            && ! $this->isDelivered()
            && ! $this->isCancelled();
    }

    public function recalculateTotals(): void
    {
        $subtotal = $this->items->sum('total_price')
            + $this->services->sum('price');

        $this->subtotal          = $subtotal;
        $this->total_amount      = $subtotal - $this->discount_amount + $this->tax_amount;
        $this->remaining_balance = $this->total_amount - $this->advance_paid;
        $this->saveQuietly();
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber($order->organization_id);
            }
        });
    }

    public static function generateOrderNumber(int $organizationId): string
    {
        $settings = OrganizationSetting::where('organization_id', $organizationId)->first();
        $prefix   = $settings?->order_prefix ?? 'ORD';
        $count    = static::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->count() + 1;

        return $prefix . '-' . now()->year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
    }
}
