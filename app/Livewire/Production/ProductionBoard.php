<?php

namespace App\Livewire\Production;

use Livewire\Component;
use App\Models\ProductionTask;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\TenantContext;

class ProductionBoard extends Component
{
    public string $filter = 'pending';

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $user = auth()->user();

        $tasks = ProductionTask::with(['order.customer', 'assignee'])
            ->where('organization_id', $org->id)
            ->when(!$user->isSuperAdmin() && !$user->hasPermissionInOrganization('production.view_all', $org->id),
                fn ($q) => $q->where('assigned_to', $user->id)
            )
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
            ->latest()
            ->paginate(20);

        $tailors = User::whereIn('id', OrganizationMember::where('organization_id', $org->id)->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.production.production-board', compact('tasks', 'tailors'))
            ->layout('layouts.app', ['title' => __('nav.production')]);
    }

    public function assignTask(int $taskId, int $userId, TenantContext $tenant): void
    {
        $task = ProductionTask::findOrFail($taskId);
        $org = $tenant->getOrganization();
        if ($task->organization_id !== $org->id) {
            abort(403);
        }

        $task->update([
            'assigned_to' => $userId,
            'assigned_by' => auth()->id(),
            'status'      => 'in_progress',
            'started_at'  => $task->started_at ?? now(),
        ]);
        $this->dispatch('task-assigned');
    }

    public function updateTaskStatus(int $taskId, string $status, TenantContext $tenant, \App\Services\OrderService $orderService): void
    {
        $task = ProductionTask::with('order')->findOrFail($taskId);
        $org  = $tenant->getOrganization();
        if ($task->organization_id !== $org->id) {
            abort(403);
        }

        $updates = ['status' => $status];
        if ($status === 'completed') {
            $updates['completed_at'] = now();
            if ($task->order && !in_array($task->order->current_status, ['ready_for_delivery', 'delivered', 'cancelled'])) {
                $orderService->transitionStatus(
                    $task->order,
                    auth()->user(),
                    'ready_for_delivery',
                    'تم إتمام الخياطة — الطلب جاهز وتم إرساله لمدير المحل'
                );
            }
        }
        $task->update($updates);
        session()->flash('success', 'تم إتمام المهمة وإبلاغ مدير المحل بأن الطلب جاهز!');
    }
}
