<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToTenant;

class Customer extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $fillable = [
        'organization_id', 'shop_id', 'name', 'phone', 'phone_secondary',
        'email', 'address', 'gender', 'birth_date', 'notes',
        'outstanding_balance', 'currency',
    ];

    protected function casts(): array
    {
        return [
            'birth_date'          => 'date',
            'outstanding_balance' => 'decimal:2',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function measurements()
    {
        return $this->hasMany(CustomerMeasurement::class);
    }

    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->name;
    }
}
