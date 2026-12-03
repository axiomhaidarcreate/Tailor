<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderService extends Model
{
    protected $fillable = ['order_id', 'order_item_id', 'service_id', 'price', 'notes'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
