<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class OrderStatus extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'key', 'label_ar', 'label_en', 'color',
        'is_terminal', 'is_cancellation', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_terminal'     => 'boolean',
            'is_cancellation' => 'boolean',
            'is_active'       => 'boolean',
        ];
    }
}
