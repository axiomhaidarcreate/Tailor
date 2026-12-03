<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Models\Organization;
use App\Models\Order;
use App\Models\User;
use App\Models\Subscription;

class SuperAdminDashboard extends Component
{
    public array $stats = [];
    public array $pendingPayments = [];
    public array $recentOrgs = [];

    public function mount(): void
    {
        $this->stats = [
            'total_orgs'          => Organization::count(),
            'active_orgs'         => Organization::where('status', 'active')->count(),
            'suspended_orgs'      => Organization::where('status', 'suspended')->count(),
            'trial_orgs'          => Subscription::where('status', 'trial')->count(),
            'pending_payments'    => \App\Models\SubscriptionPayment::where('status', 'pending')->count(),
            'total_users'         => User::count(),
            'total_orders'        => Order::count(),
            'subscriptions_total' => Subscription::where('status', 'active')->count(),
        ];

        $this->pendingPayments = \App\Models\SubscriptionPayment::with(['organization'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($p) => [
                'id'           => $p->id,
                'org'          => $p->organization?->name,
                'amount'       => $p->amount,
                'currency'     => $p->currency,
                'submitted_at' => $p->created_at->diffForHumans(),
            ])->toArray();

        $this->recentOrgs = Organization::latest()->limit(5)->get()
            ->map(fn($o) => [
                'id'     => $o->id,
                'name'   => $o->name,
                'status' => $o->status,
                'plan'   => $o->activeSubscription?->plan?->name ?? '—',
                'date'   => $o->created_at->format('Y-m-d'),
            ])->toArray();
    }

    public function render()
    {
        return view('livewire.dashboard.super-admin-dashboard')
            ->layout('layouts.app', ['title' => 'لوحة إدارة المنصة']);
    }
}
