<?php

namespace App\Livewire\Customers;

use Livewire\Component;
use App\Models\Customer;
use App\Models\OrderStatus;
use App\Services\TenantContext;

class CustomerDetail extends Component
{
    public Customer $customer;

    public function mount(Customer $customer, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        if ($customer->organization_id !== $org->id) {
            abort(403);
        }
        $this->customer = $customer->load([
            'orders',
            'measurements.template',
        ]);
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $statusMap = OrderStatus::where('organization_id', $org->id)->get()->keyBy('key');

        return view('livewire.customers.customer-detail', compact('statusMap'))
            ->layout('layouts.app', ['title' => $this->customer->name]);
    }
}
