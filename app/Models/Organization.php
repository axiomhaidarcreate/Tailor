<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAuditLog;

class Organization extends Model
{
    use HasFactory, SoftDeletes, HasAuditLog;

    protected $fillable = [
        'owner_id', 'name', 'slug', 'currency', 'locale',
        'timezone', 'logo', 'phone', 'email', 'address',
        'website', 'settings', 'status',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    // ─── Relationships ───────────────────────────────────────────────────────

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot('is_owner', 'joined_at')
            ->withTimestamps();
    }

    public function shops()
    {
        return $this->hasMany(Shop::class);
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function settings()
    {
        return $this->hasOne(OrganizationSetting::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function roles()
    {
        return $this->hasMany(Role::class);
    }

    // ─── Subscription Helpers ────────────────────────────────────────────────

    public function hasActiveSubscription(): bool
    {
        $sub = $this->subscription;
        return $sub && in_array($sub->status, ['active', 'trial', 'grace']);
    }

    public function isInGracePeriod(): bool
    {
        $sub = $this->subscription;
        return $sub && $sub->status === 'grace';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function getActivePlanAttribute()
    {
        return $this->subscription?->plan;
    }

    // ─── Limit Checkers ──────────────────────────────────────────────────────

    public function canAddShop(): bool
    {
        $max = $this->activePlan?->max_shops ?? 0;
        return $this->shops()->count() < $max;
    }

    public function canAddBranch(): bool
    {
        $max = $this->activePlan?->max_branches ?? 0;
        return $this->branches()->count() < $max;
    }

    public function canAddEmployee(): bool
    {
        $max = $this->activePlan?->max_employees ?? 0;
        return $this->employees()->count() < $max;
    }
}
