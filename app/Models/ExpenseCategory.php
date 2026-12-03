<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class ExpenseCategory extends Model
{
    use BelongsToTenant;

    protected $fillable = ['organization_id', 'name_ar', 'name_en'];

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
