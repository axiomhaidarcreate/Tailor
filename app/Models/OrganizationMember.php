<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationMember extends Model
{
    protected $fillable = [
        'organization_id', 'user_id', 'is_owner', 'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner'  => 'boolean',
            'joined_at' => 'datetime',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
