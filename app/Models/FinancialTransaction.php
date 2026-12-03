<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\HasAuditLog;

class FinancialTransaction extends Model
{
    use BelongsToTenant, HasAuditLog;

    protected $fillable = [
        'organization_id', 'account_id', 'order_id', 'customer_id', 'supplier_id',
        'payment_method_id', 'created_by', 'reference_number', 'type',
        'amount', 'currency', 'description', 'transaction_date',
        'is_reversed', 'reversed_by', 'reversed_at', 'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'           => 'decimal:2',
            'transaction_date' => 'date',
            'is_reversed'      => 'boolean',
            'reversed_at'      => 'datetime',
        ];
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
