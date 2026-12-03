<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Services\TenantContext;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Customer;
use App\Models\FinancialTransaction;

class OrganizationDashboard extends Component
{
    public array $stats = [];
    public array $recentOrders = [];
    public ?array $subscriptionInfo = null;

    public function mount(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        if (!$org) {
            $this->redirect(route('subscription.index'));
            return;
        }

        $sub = $org->subscription()->with('plan')->latest()->first();
        if ($sub) {
            $endDate = $sub->status === 'trial' ? $sub->trial_ends_at : $sub->expires_at;
            $this->subscriptionInfo = [
                'plan_name' => $sub->plan?->name ?? '—',
                'price'     => $sub->plan?->price ?? 0,
                'currency'  => $sub->plan?->currency ?? $org->currency,
                'status'    => $sub->status,
                'ends_at'   => $endDate?->format('Y/m/d'),
            ];
        }

        $this->loadStats($org->id);
        $this->loadRecentOrders($org->id);
    }

    private function loadStats(int $orgId): void
    {
        $terminalKeys = OrderStatus::where('organization_id', $orgId)
            ->where(fn ($q) => $q->where('is_terminal', true)->orWhere('is_cancellation', true))
            ->pluck('key')
            ->all();

        $this->stats = [
            'total_orders'      => Order::where('organization_id', $orgId)->count(),
            'pending_orders'    => Order::where('organization_id', $orgId)
                ->when(! empty($terminalKeys), fn ($q) => $q->whereNotIn('current_status', $terminalKeys))
                ->count(),
            'total_customers'   => Customer::where('organization_id', $orgId)->count(),
            'revenue_month'     => FinancialTransaction::where('organization_id', $orgId)
                ->where('type', 'income')
                ->whereMonth('transaction_date', now()->month)
                ->whereYear('transaction_date', now()->year)
                ->sum('amount'),
            'orders_this_month' => Order::where('organization_id', $orgId)
                ->whereMonth('created_at', now()->month)
                ->count(),
        ];
    }

    private function loadRecentOrders(int $orgId): void
    {
        $statuses = OrderStatus::where('organization_id', $orgId)->get()->keyBy('key');

        $this->recentOrders = Order::with(['customer'])
            ->where('organization_id', $orgId)
            ->latest()
            ->limit(8)
            ->get()
            ->map(function ($o) use ($statuses) {
                $st = $statuses->get($o->current_status);
                return [
                    'id'           => $o->id,
                    'order_number' => $o->order_number,
                    'customer'     => $o->customer?->name,
                    'total'        => $o->total_amount,
                    'status'       => $st?->label_ar ?? $o->current_status,
                    'status_color' => $st?->color ?? '#6B7280',
                    'due_date'     => $o->expected_delivery_date?->format('Y-m-d'),
                    'created_at'   => $o->created_at->diffForHumans(),
                ];
            })->toArray();
    }

    public function render()
    {
        return view('livewire.dashboard.organization-dashboard')
            ->layout('layouts.app', ['title' => __('nav.dashboard')]);
    }
}
