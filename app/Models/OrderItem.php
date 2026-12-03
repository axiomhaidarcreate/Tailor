<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'customer_measurement_id', 'description',
        'garment_type', 'quantity', 'unit_price', 'discount', 'total_price', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price'  => 'decimal:2',
            'discount'    => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function measurement()
    {
        return $this->belongsTo(CustomerMeasurement::class, 'customer_measurement_id');
    }

    public function services()
    {
        return $this->hasMany(OrderService::class);
    }
}
