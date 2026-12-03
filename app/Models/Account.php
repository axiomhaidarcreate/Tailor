<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Account extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'branch_id', 'name', 'type',
        'balance', 'opening_balance', 'currency', 'bank_name', 'account_number', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'balance'         => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'is_active'       => 'boolean',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class);
    }
}
