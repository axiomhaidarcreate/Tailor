<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeasurementValue extends Model
{
    protected $fillable = ['customer_measurement_id', 'field_id', 'value'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2'];
    }

    public function measurement()
    {
        return $this->belongsTo(CustomerMeasurement::class, 'customer_measurement_id');
    }

    public function field()
    {
        return $this->belongsTo(MeasurementField::class, 'field_id');
    }
}
