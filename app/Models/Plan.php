<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'price', 'currency',
        'max_shops', 'max_branches', 'max_employees', 'storage_limit_mb',
        'max_orders_per_month', 'trial_days', 'grace_period_days',
        'is_active', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price'         => 'decimal:2',
            'is_active'     => 'boolean',
            'is_featured'   => 'boolean',
        ];
    }

    public function durations()
    {
        return $this->hasMany(PlanDuration::class)->where('is_active', true)->orderBy('duration_days');
    }

    public function features()
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasFeature(string $key): bool
    {
        return $this->features()->where('feature_key', $key)
            ->where('feature_value', 'true')->exists();
    }
}
