<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Purchase extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'supplier_id', 'created_by', 'purchase_number',
        'total_amount', 'paid_amount', 'remaining_amount', 'currency',
        'purchase_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount'     => 'decimal:2',
            'paid_amount'      => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'purchase_date'    => 'date',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
