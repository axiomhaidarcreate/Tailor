<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeasurementField extends Model
{
    protected $fillable = [
        'template_id', 'field_key', 'field_label_ar', 'field_label_en',
        'unit', 'sort_order', 'is_required',
    ];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function template()
    {
        return $this->belongsTo(MeasurementTemplate::class, 'template_id');
    }
}
