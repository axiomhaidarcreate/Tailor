<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class SubscriptionPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'subscription_id', 'organization_id', 'plan_duration_id',
        'amount', 'currency', 'payment_method', 'reference_number',
        'notes', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function planDuration()
    {
        return $this->belongsTo(PlanDuration::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function proofs()
    {
        return $this->hasMany(PaymentProof::class);
    }
}
