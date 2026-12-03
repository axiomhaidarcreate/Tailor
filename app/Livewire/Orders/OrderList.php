<?php

namespace App\Livewire\Orders;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\TenantContext;

class OrderList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 15;

    protected $queryString = ['search', 'statusFilter'];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        $orders = Order::with(['customer', 'branch', 'tailor'])
            ->where('organization_id', $org->id)
            ->when(!$user->isSuperAdmin() && !$user->hasPermissionInOrganization('production.view_all', $org->id),
                fn ($q) => $q->where('assigned_tailor_id', $user->id)
            )
            ->when($this->search, fn($q) => $q->where(function ($q) {
                $q->where('order_number', 'like', "%{$this->search}%")
                  ->orWhereHas('customer', fn($q) => $q->where('name', 'like', "%{$this->search}%"));
            }))
            ->when($this->statusFilter, fn($q) => $q->where('current_status', $this->statusFilter))
            ->when($this->dateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->latest()
            ->paginate($this->perPage);

        $statuses = OrderStatus::where('organization_id', $org->id)->orderBy('sort_order')->get();
        $statusMap = $statuses->keyBy('key');

        return view('livewire.orders.order-list', compact('orders', 'statuses', 'statusMap'))
            ->layout('layouts.app', ['title' => __('nav.orders')]);
    }
}
