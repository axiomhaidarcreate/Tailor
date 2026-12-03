<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class CustomerMeasurement extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'customer_id', 'template_id', 'recorded_by', 'label', 'notes',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function template()
    {
        return $this->belongsTo(MeasurementTemplate::class, 'template_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function values()
    {
        return $this->hasMany(MeasurementValue::class);
    }
}
