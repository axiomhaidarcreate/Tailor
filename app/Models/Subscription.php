<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Subscription extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'plan_id', 'plan_duration_id', 'status',
        'duration_days', 'amount', 'currency',
        'starts_at', 'expires_at', 'trial_ends_at', 'grace_ends_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at'      => 'datetime',
            'expires_at'     => 'datetime',
            'trial_ends_at'  => 'datetime',
            'grace_ends_at'  => 'datetime',
            'amount'         => 'decimal:2',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial']);
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->expires_at && $this->expires_at->isPast() && $this->status !== 'grace');
    }

    public function daysRemaining(): int
    {
        if (! $this->expires_at) return 0;
        return max(0, (int) now()->diffInDays($this->expires_at, false));
    }

    /**
     * Activate subscription server-side — never trust client-submitted dates.
     */
    public function activate(int $durationDays): void
    {
        $this->update([
            'status'     => 'active',
            'starts_at'  => now(),
            'expires_at' => now()->addDays($durationDays),
        ]);
    }
}
