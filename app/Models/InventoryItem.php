<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class InventoryItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'branch_id', 'name', 'sku', 'category',
        'unit', 'quantity', 'min_quantity', 'unit_cost', 'currency', 'color', 'description',
    ];

    protected function casts(): array
    {
        return [
            'quantity'     => 'decimal:3',
            'min_quantity' => 'decimal:3',
            'unit_cost'    => 'decimal:2',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return bccomp((string) $this->quantity, (string) $this->min_quantity, 3) <= 0;
    }
}
