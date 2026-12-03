<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(private TenantContext $tenantContext) {}

    /** GET /api/v1/reports/dashboard */
    public function dashboard(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $user = $request->user();
        $from = $request->from_date ?? now()->startOfMonth()->toDateString();
        $to   = $request->to_date   ?? now()->toDateString();

        // Super Admin dashboard
        if ($user->isSuperAdmin()) {
            return response()->json($this->superAdminStats());
        }

        $data = [
            'shops_count'     => $org->shops()->count(),
            'branches_count'  => $org->branches()->count(),
            'employees_count' => $org->employees()->count(),
            'customers_count' => $org->customers()->count(),
            'orders' => [
                'total'        => $org->orders()->count(),
                'new'          => $org->orders()->where('current_status', 'new')->count(),
                'in_progress'  => $org->orders()->whereNotIn('current_status', ['new', 'delivered', 'cancelled'])->count(),
                'delivered'    => $org->orders()->where('current_status', 'delivered')->count(),
                'late'         => $org->orders()->whereRaw('expected_delivery_date < NOW()')->whereNotIn('current_status', ['delivered', 'cancelled'])->count(),
            ],
            'finance' => [
                'income'          => (string) \App\Models\FinancialTransaction::where('organization_id', $org->id)->whereIn('type', ['income', 'advance'])->where('is_reversed', false)->whereBetween('transaction_date', [$from, $to])->sum('amount'),
                'expenses'        => (string) \App\Models\FinancialTransaction::where('organization_id', $org->id)->whereIn('type', ['expense', 'refund'])->where('is_reversed', false)->whereBetween('transaction_date', [$from, $to])->sum('amount'),
                'outstanding'     => (string) \App\Models\Customer::where('organization_id', $org->id)->sum('outstanding_balance'),
            ],
            'subscription' => $org->subscription ? [
                'status'     => $org->subscription->status,
                'days_left'  => $org->subscription->daysRemaining(),
                'plan'       => $org->subscription->plan->name ?? null,
            ] : null,
            'low_stock_count' => \App\Models\InventoryItem::where('organization_id', $org->id)->whereRaw('quantity <= min_quantity')->count(),
        ];

        return response()->json($data);
    }

    /** GET /api/v1/reports/production */
    public function production(Request $request): JsonResponse
    {
        $org  = $this->tenantContext->getOrganization();
        $from = $request->from_date ?? now()->startOfMonth()->toDateString();
        $to   = $request->to_date   ?? now()->toDateString();

        $data = \App\Models\ProductionTask::where('organization_id', $org->id)
            ->selectRaw('assigned_to, COUNT(*) as total, SUM(status = "completed") as completed, SUM(status = "pending") as pending, SUM(status = "in_progress") as in_progress')
            ->with('assignee:id,name')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('assigned_to')
            ->get();

        return response()->json(['production_by_tailor' => $data]);
    }

    private function superAdminStats(): array
    {
        return [
            'total_organizations'   => \App\Models\Organization::withoutGlobalScopes()->count(),
            'active_subscriptions'  => \App\Models\Subscription::where('status', 'active')->count(),
            'trial_subscriptions'   => \App\Models\Subscription::where('status', 'trial')->count(),
            'expired_subscriptions' => \App\Models\Subscription::where('status', 'expired')->count(),
            'pending_payments'      => \App\Models\SubscriptionPayment::where('status', 'pending')->count(),
            'revenue_this_month'    => (string) \App\Models\SubscriptionPayment::where('status', 'approved')->whereMonth('reviewed_at', now()->month)->sum('amount'),
            'plans_summary'         => \App\Models\Plan::withCount(['subscriptions as active_count' => fn ($q) => $q->where('status', 'active')])->get(['id', 'name']),
        ];
    }
}
