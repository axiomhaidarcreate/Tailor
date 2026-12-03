<?php

namespace App\Livewire\Measurements;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\CustomerMeasurement;
use App\Services\TenantContext;

class MeasurementList extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();

        $measurements = CustomerMeasurement::with(['customer', 'template', 'recorder'])
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->when($this->search, fn ($q) => $q->whereHas('customer', fn ($c) =>
                $c->where('name', 'like', "%{$this->search}%")
                  ->orWhere('phone', 'like', "%{$this->search}%")
            ))
            ->latest()
            ->paginate(20);

        return view('livewire.measurements.measurement-list', compact('measurements'))
            ->layout('layouts.app', ['title' => __('nav.measurements')]);
    }
}
