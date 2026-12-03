<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToTenant;

class Employee extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $fillable = [
        'organization_id', 'user_id', 'shop_id', 'branch_id',
        'employee_number', 'job_title', 'salary', 'currency',
        'hire_date', 'termination_date', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'salary'           => 'decimal:2',
            'hire_date'        => 'date',
            'termination_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
