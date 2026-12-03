<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Plan;
use App\Models\PlanDuration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    /**
     * Start a trial subscription when an organization is created.
     */
    public function startTrial(Organization $org, Plan $plan): Subscription
    {
        return DB::transaction(function () use ($org, $plan) {
            // Cancel any existing subscription
            $org->subscriptions()->whereNotIn('status', ['cancelled'])->update(['status' => 'cancelled']);

            return Subscription::create([
                'organization_id' => $org->id,
                'plan_id'         => $plan->id,
                'status'          => 'trial',
                'duration_days'   => $plan->trial_days,
                'amount'          => 0,
                'currency'        => 'YER',
                'starts_at'       => now(),
                'trial_ends_at'   => now()->addDays($plan->trial_days),
                'expires_at'      => now()->addDays($plan->trial_days),
            ]);
        });
    }

    /**
     * Organization submits a subscription request with payment.
     * Returns the payment record — status = pending.
     */
    public function requestSubscription(
        Organization $org,
        PlanDuration $duration,
        array $paymentData
    ): SubscriptionPayment {
        return DB::transaction(function () use ($org, $duration, $paymentData) {
            // Create or update subscription record
            $subscription = Subscription::firstOrCreate(
                ['organization_id' => $org->id, 'status' => 'pending'],
                [
                    'plan_id'         => $duration->plan_id,
                    'plan_duration_id' => $duration->id,
                    'status'          => 'pending',
                    'duration_days'   => $duration->duration_days,
                    'amount'          => $duration->price,
                    'currency'        => $paymentData['currency'] ?? 'YER',
                ]
            );

            // Create payment record
            return SubscriptionPayment::create([
                'subscription_id'   => $subscription->id,
                'organization_id'   => $org->id,
                'plan_duration_id'  => $duration->id,
                'amount'            => $duration->price,
                'currency'          => $paymentData['currency'] ?? 'YER',
                'payment_method'    => $paymentData['payment_method'],
                'reference_number'  => $paymentData['reference_number'] ?? null,
                'notes'             => $paymentData['notes'] ?? null,
                'status'            => 'pending',
            ]);
        });
    }

    /**
     * Super Admin approves payment — activates subscription server-side.
     */
    public function approvePayment(SubscriptionPayment $payment, int $reviewerId): void
    {
        DB::transaction(function () use ($payment, $reviewerId) {
            $payment->update([
                'status'      => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $subscription = $payment->subscription;
            $duration     = $payment->planDuration ?? $subscription->planDuration;
            $days         = $duration?->duration_days ?? $subscription->duration_days;

            $subscription->activate($days);

            // Update org status
            $subscription->organization->update(['status' => 'active']);

            Log::info("Subscription activated", [
                'org_id'  => $subscription->organization_id,
                'plan_id' => $subscription->plan_id,
                'days'    => $days,
                'expires' => $subscription->expires_at,
            ]);
        });
    }

    /**
     * Super Admin rejects payment.
     */
    public function rejectPayment(SubscriptionPayment $payment, int $reviewerId, string $reason): void
    {
        $payment->update([
            'status'           => 'rejected',
            'reviewed_by'      => $reviewerId,
            'reviewed_at'      => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Check all subscriptions and transition expired ones to grace or expired status.
     * Called by the scheduler daily.
     */
    public function processExpirations(): void
    {
        DB::transaction(function () {
            $now = now();

            // Active subscriptions past their expiry → grace period
            Subscription::where('status', 'active')
                ->where('expires_at', '<=', $now)
                ->each(function (Subscription $sub) use ($now) {
                    $graceDays  = $sub->plan->grace_period_days ?? 7;
                    $graceEnds  = $now->copy()->addDays($graceDays);
                    $sub->update([
                        'status'       => 'grace',
                        'grace_ends_at' => $graceEnds,
                    ]);
                    $sub->organization->update(['status' => 'expired']);
                });

            // Grace period subs past grace_ends_at → expired
            Subscription::where('status', 'grace')
                ->where('grace_ends_at', '<=', $now)
                ->each(function (Subscription $sub) {
                    $sub->update(['status' => 'expired']);
                });

            // Trials past trial_ends_at → expired
            Subscription::where('status', 'trial')
                ->where('trial_ends_at', '<=', $now)
                ->each(function (Subscription $sub) {
                    $sub->update(['status' => 'expired']);
                    $sub->organization->update(['status' => 'expired']);
                });
        });
    }
}
