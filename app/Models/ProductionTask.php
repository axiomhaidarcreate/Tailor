<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class ProductionTask extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'order_id', 'order_item_id', 'assigned_to',
        'assigned_by', 'task_type', 'priority', 'status',
        'due_date', 'started_at', 'completed_at', 'notes', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'due_date'     => 'date',
            'started_at'   => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
