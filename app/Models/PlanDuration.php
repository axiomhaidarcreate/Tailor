<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanDuration extends Model
{
    protected $fillable = [
        'plan_id', 'duration_days', 'label_ar', 'label_en',
        'price', 'discount_percent', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price'            => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'is_active'        => 'boolean',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
