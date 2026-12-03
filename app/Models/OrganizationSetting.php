<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationSetting extends Model
{
    protected $fillable = [
        'organization_id', 'currency', 'locale', 'timezone',
        'order_statuses', 'notification_settings', 'require_advance_payment',
        'default_tax_rate', 'invoice_prefix', 'order_prefix',
    ];

    protected function casts(): array
    {
        return [
            'order_statuses'          => 'array',
            'notification_settings'   => 'array',
            'require_advance_payment' => 'boolean',
            'default_tax_rate'        => 'decimal:2',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}
