<?php

namespace App\Livewire\Orders;

use Livewire\Component;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrganizationMember;
use App\Models\ProductionTask;
use App\Models\User;
use App\Services\OrderService;
use App\Services\TenantContext;

class OrderDetail extends Component
{
    public Order $order;
    public string $newStatusKey = '';
    public string $statusNote = '';
    public bool $showStatusModal = false;

    public ?int $selectedTailorId = null;

    public function mount(Order $order, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        if (!$org || $order->organization_id !== $org->id) {
            abort(403);
        }
        $this->order = $order->load([
            'customer.measurements.template',
            'customer.measurements.values.field',
            'tailor',
            'items.measurement.values.field',
            'items.measurement.template',
            'statusHistory.changedBy',
            'branch.shop',
        ]);
        $this->selectedTailorId = $order->assigned_tailor_id;
    }

    public function assignTailor(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->hasPermissionInOrganization('orders.assign_tailor', $org->id)) {
            abort(403);
        }

        if (!$this->selectedTailorId) {
            return;
        }

        $this->order->update(['assigned_tailor_id' => $this->selectedTailorId]);

        ProductionTask::updateOrCreate(
            ['order_id' => $this->order->id, 'organization_id' => $org->id],
            [
                'assigned_to' => $this->selectedTailorId,
                'assigned_by' => auth()->id(),
                'task_type'   => 'sewing',
                'status'      => 'pending',
                'due_date'    => $this->order->expected_delivery_date,
            ]
        );

        $this->order->refresh()->load('tailor');
        session()->flash('success', 'تم تحويل الطلب إلى حساب الخياط بنجاح');
    }

    public function startSewing(OrderService $service, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        if ($this->order->assigned_tailor_id !== $user->id && !$user->hasPermissionInOrganization('production.update_status', $org->id)) {
            abort(403);
        }

        $service->transitionStatus($this->order, $user, 'sewing', 'بدأ الخياط العمل على الطلب');

        ProductionTask::where('order_id', $this->order->id)
            ->where('organization_id', $org->id)
            ->update([
                'status'     => 'in_progress',
                'started_at' => now(),
            ]);

        $this->order->refresh()->load(['statusHistory.changedBy']);
        session()->flash('success', 'تم تحديث الحالة إلى: قيد الخياطة');
    }

    public function markReadyForManager(OrderService $service, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        if ($this->order->assigned_tailor_id !== $user->id && !$user->hasPermissionInOrganization('production.update_status', $org->id)) {
            abort(403);
        }

        $service->transitionStatus(
            $this->order,
            $user,
            'ready_for_delivery',
            'تم إتمام الخياطة — الطلب جاهز وتم إرساله لمدير المحل'
        );

        ProductionTask::where('order_id', $this->order->id)
            ->where('organization_id', $org->id)
            ->update([
                'status'       => 'completed',
                'completed_at' => now(),
            ]);

        $this->order->refresh()->load(['statusHistory.changedBy']);
        session()->flash('success', 'تم إبلاغ مدير المحل بأن الطلب جاهز للتسليم!');
    }

    public function openStatusModal(): void
    {
        $this->showStatusModal = true;
    }

    public function closeStatusModal(): void
    {
        $this->showStatusModal = false;
        $this->newStatusKey = '';
        $this->statusNote = '';
    }

    public function updateStatus(OrderService $service, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->hasPermissionInOrganization('orders.approve', $org->id)) {
            abort(403);
        }

        $this->validate([
            'newStatusKey' => ['required', 'string'],
        ]);

        $service->transitionStatus($this->order, $user, $this->newStatusKey, $this->statusNote ?: null);
        $this->order->refresh()->load(['statusHistory.changedBy']);
        $this->closeStatusModal();
        $this->dispatch('status-updated');
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        $statuses = OrderStatus::where('organization_id', $org->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $statusMap = $statuses->keyBy('key');

        $tailors = User::whereIn('id', OrganizationMember::where('organization_id', $org->id)->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $canManageOrder = $user->isSuperAdmin() || $user->hasPermissionInOrganization('orders.assign_tailor', $org->id);
        $canChangeAnyStatus = $user->isSuperAdmin() || $user->hasPermissionInOrganization('orders.approve', $org->id);
        $isAssignedTailor = $this->order->assigned_tailor_id === $user->id || $user->hasPermissionInOrganization('production.update_status', $org->id);

        return view('livewire.orders.order-detail', compact('statuses', 'statusMap', 'tailors', 'canManageOrder', 'canChangeAnyStatus', 'isAssignedTailor'))
            ->layout('layouts.app', ['title' => 'الطلب #' . $this->order->order_number]);
    }
}
