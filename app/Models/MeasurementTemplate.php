<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class MeasurementTemplate extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'name_ar', 'name_en', 'garment_type',
        'unit', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function fields()
    {
        return $this->hasMany(MeasurementField::class, 'template_id')->orderBy('sort_order');
    }

    public function customerMeasurements()
    {
        return $this->hasMany(CustomerMeasurement::class, 'template_id');
    }
}
