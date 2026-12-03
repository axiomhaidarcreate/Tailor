<?php

namespace App\Livewire\Reports;

use Livewire\Component;
use App\Services\TenantContext;
use App\Models\Order;
use App\Models\FinancialTransaction;
use App\Models\Customer;
use App\Models\ProductionTask;

class ReportsDashboard extends Component
{
    public string $period = 'month';

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $now = now();

        $dateFrom = match($this->period) {
            'week'  => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            'year'  => $now->copy()->startOfYear(),
            default => $now->copy()->startOfMonth(),
        };

        $data = [
            'orders_count'    => Order::where('organization_id', $org->id)->where('created_at', '>=', $dateFrom)->count(),
            'revenue'         => FinancialTransaction::where('organization_id', $org->id)->where('type', 'income')->where('transaction_date', '>=', $dateFrom)->sum('amount'),
            'expenses'        => FinancialTransaction::where('organization_id', $org->id)->where('type', 'expense')->where('transaction_date', '>=', $dateFrom)->sum('amount'),
            'new_customers'   => Customer::where('organization_id', $org->id)->where('created_at', '>=', $dateFrom)->count(),
            'completed_tasks' => ProductionTask::where('organization_id', $org->id)->where('status', 'completed')->where('created_at', '>=', $dateFrom)->count(),
        ];
        $data['net'] = bcsub((string)$data['revenue'], (string)$data['expenses'], 2);

        return view('livewire.reports.reports-dashboard', compact('data'))
            ->layout('layouts.app', ['title' => __('nav.reports')]);
    }
}
