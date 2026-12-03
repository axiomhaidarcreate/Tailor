<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Organization;

class OrganizationList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    public function suspendOrg(int $orgId): void
    {
        Organization::findOrFail($orgId)->update(['status' => 'suspended']);
        session()->flash('success', 'تم تعليق المؤسسة');
    }

    public function reactivateOrg(int $orgId): void
    {
        Organization::findOrFail($orgId)->update(['status' => 'active']);
        session()->flash('success', 'تم إعادة تفعيل المؤسسة');
    }

    public function manageOrg(int $orgId): void
    {
        session(['active_organization_id' => $orgId]);
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        $orgs = Organization::withCount(['members', 'orders'])
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.organization-list', compact('orgs'))
            ->layout('layouts.app', ['title' => 'إدارة المؤسسات']);
    }
}
