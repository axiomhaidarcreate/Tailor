<?php

namespace App\Livewire\Finance;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\FinancialTransaction;
use App\Services\TenantContext;

class TransactionList extends Component
{
    use WithPagination;

    public string $type = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 20;

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();

        $transactions = FinancialTransaction::with(['account', 'paymentMethod', 'customer'])
            ->where('organization_id', $org->id)
            ->when($this->type, fn($q) => $q->where('type', $this->type))
            ->when($this->dateFrom, fn($q) => $q->whereDate('transaction_date', '>=', $this->dateFrom))
            ->when($this->dateTo,   fn($q) => $q->whereDate('transaction_date', '<=', $this->dateTo))
            ->latest('transaction_date')
            ->paginate($this->perPage);

        $summary = [
            'income'  => FinancialTransaction::where('organization_id', $org->id)->where('type', 'income')->sum('amount'),
            'expense' => FinancialTransaction::where('organization_id', $org->id)->where('type', 'expense')->sum('amount'),
        ];
        $summary['balance'] = bcsub((string)$summary['income'], (string)$summary['expense'], 2);

        return view('livewire.finance.transaction-list', compact('transactions', 'summary'))
            ->layout('layouts.app', ['title' => __('nav.finance')]);
    }
}
