<?php

namespace App\Livewire\Customers;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Customer;
use App\Services\TenantContext;

class CustomerList extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 20;

    protected $queryString = ['search'];

    public function updatingSearch(): void { $this->resetPage(); }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();

        $customers = Customer::where('organization_id', $org->id)
            ->when($this->search, fn($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('phone', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%");
            }))
            ->withCount(['orders'])
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.customers.customer-list', compact('customers'))
            ->layout('layouts.app', ['title' => __('nav.customers')]);
    }
}
