<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelRole extends Model
{
    protected $fillable = [
        'role_id', 'model_type', 'model_id',
        'organization_id', 'shop_id', 'branch_id',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function model()
    {
        return $this->morphTo();
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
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
