<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Service extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'name_ar', 'name_en', 'category',
        'base_price', 'currency', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_active'  => 'boolean',
        ];
    }

    public function prices()
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function resolvePrice(?int $branchId = null, ?string $garmentType = null): string
    {
        $specific = $this->prices()
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($garmentType, fn($q) => $q->where('garment_type', $garmentType))
            ->first();

        return $specific ? (string) $specific->price : (string) $this->base_price;
    }
}
