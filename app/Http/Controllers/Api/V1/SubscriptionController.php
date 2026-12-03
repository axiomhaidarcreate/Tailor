<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private TenantContext $tenantContext
    ) {}

    /** GET /api/v1/subscriptions/plans */
    public function plans(): JsonResponse
    {
        $plans = Plan::where('is_active', true)
            ->with(['durations' => fn ($q) => $q->orderBy('duration_days'), 'features'])
            ->orderBy('sort_order')
            ->get();

        return response()->json(['plans' => $plans]);
    }

    /** GET /api/v1/subscriptions/current */
    public function current(): JsonResponse
    {
        $org = $this->tenantContext->getOrganization();
        $sub = $org->subscription()->with('plan.durations', 'payments')->first();

        return response()->json([
            'subscription' => $sub,
            'days_remaining' => $sub?->daysRemaining(),
        ]);
    }

    /** POST /api/v1/subscriptions/subscribe */
    public function subscribe(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $data = $request->validate([
            'plan_duration_id' => 'required|integer|exists:plan_durations,id',
            'payment_method'   => 'required|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'notes'            => 'nullable|string',
            'currency'         => 'nullable|in:YER,SAR,USD',
        ]);

        $duration = \App\Models\PlanDuration::where('is_active', true)->findOrFail($data['plan_duration_id']);
        $payment  = $this->subscriptionService->requestSubscription($org, $duration, $data);

        return response()->json([
            'message' => __('subscription.pending_review'),
            'payment' => $payment,
        ], 201);
    }

    /** POST /api/v1/subscriptions/payment-proof */
    public function uploadProof(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subscription_payment_id' => 'required|integer',
            'proof'                   => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $org     = $this->tenantContext->getOrganization();
        $payment = SubscriptionPayment::where('organization_id', $org->id)
            ->findOrFail($data['subscription_payment_id']);

        $file = $request->file('proof');
        $path = $file->store("proofs/org-{$org->id}", 'private'); // Private disk — not public!

        $proof = $payment->proofs()->create([
            'file_path'     => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type'     => $file->getMimeType(),
            'file_size'     => $file->getSize(),
        ]);

        return response()->json(['proof' => $proof], 201);
    }

    // ─── Super Admin Actions ─────────────────────────────────────────────────

    /** GET /api/v1/admin/subscriptions/pending */
    public function pendingPayments(Request $request): JsonResponse
    {
        $payments = SubscriptionPayment::with(['organization:id,name', 'planDuration.plan:id,name', 'proofs'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return response()->json($payments);
    }

    /** POST /api/v1/admin/subscriptions/payments/{payment}/approve */
    public function approve(Request $request, int $paymentId): JsonResponse
    {
        $payment = SubscriptionPayment::findOrFail($paymentId);
        $this->subscriptionService->approvePayment($payment, $request->user()->id);

        return response()->json(['message' => __('subscription.approved')]);
    }

    /** POST /api/v1/admin/subscriptions/payments/{payment}/reject */
    public function reject(Request $request, int $paymentId): JsonResponse
    {
        $data    = $request->validate(['reason' => 'required|string|max:500']);
        $payment = SubscriptionPayment::findOrFail($paymentId);
        $this->subscriptionService->rejectPayment($payment, $request->user()->id, $data['reason']);

        return response()->json(['message' => __('subscription.rejected')]);
    }

    /** POST /api/v1/admin/organizations/{org}/suspend */
    public function suspend(int $orgId): JsonResponse
    {
        $org = \App\Models\Organization::withoutGlobalScopes()->findOrFail($orgId);
        $org->update(['status' => 'suspended']);
        $org->subscription()->update(['status' => 'suspended']);

        return response()->json(['message' => 'Organization suspended.']);
    }

    /** POST /api/v1/admin/organizations/{org}/reactivate */
    public function reactivate(Request $request, int $orgId): JsonResponse
    {
        $data    = $request->validate(['extend_days' => 'nullable|integer|min:1|max:730']);
        $org     = \App\Models\Organization::withoutGlobalScopes()->findOrFail($orgId);
        $sub     = $org->subscription;

        if ($sub) {
            $newExpiry = $sub->expires_at && $sub->expires_at->isFuture()
                ? $sub->expires_at->addDays($data['extend_days'] ?? 0)
                : now()->addDays($data['extend_days'] ?? 30);

            $sub->update([
                'status'     => 'active',
                'expires_at' => $newExpiry,
            ]);
        }

        $org->update(['status' => 'active']);

        return response()->json(['message' => 'Organization reactivated.']);
    }
}
