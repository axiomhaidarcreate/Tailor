<?php

namespace App\Livewire\Roles;

use Livewire\Component;
use App\Services\RbacService;
use App\Services\TenantContext;
use App\Models\Role;
use App\Models\Permission;

class RoleManager extends Component
{
    public bool $showForm = false;
    public ?int $editingRoleId = null;
    public string $roleName = '';
    public string $roleDescription = '';
    public array $selectedPermissions = [];

    public function openCreate(): void
    {
        $this->reset(['roleName', 'roleDescription', 'selectedPermissions']);
        $this->editingRoleId = null;
        $this->showForm = true;
    }

    public function editRole(int $id, TenantContext $tenant): void
    {
        $org  = $tenant->getOrganization();
        $role = Role::where('organization_id', $org->id)->findOrFail($id);
        $this->editingRoleId = $id;
        $this->roleName = $role->name;
        $this->roleDescription = $role->description ?? '';
        $this->selectedPermissions = $role->permissions()
            ->pluck('permissions.id')->toArray();
        $this->showForm = true;
    }

    public function saveRole(RbacService $rbac, TenantContext $tenant): void
    {
        $this->validate([
            'roleName' => ['required', 'string', 'max:100'],
        ]);

        $org  = $tenant->getOrganization();
        $user = auth()->user();

        $permissionNames = Permission::whereIn('id', $this->selectedPermissions)
            ->pluck('name')
            ->all();

        if ($this->editingRoleId) {
            $role = Role::where('organization_id', $org->id)->findOrFail($this->editingRoleId);
            $rbac->updateRole($user, $role, $org, [
                'name'        => $this->roleName,
                'description' => $this->roleDescription,
            ], $permissionNames);
            session()->flash('success', 'تم تحديث الدور بنجاح');
        } else {
            $rbac->createRole($user, $org, [
                'name'        => $this->roleName,
                'description' => $this->roleDescription,
            ], $permissionNames);
            session()->flash('success', 'تم إنشاء الدور بنجاح');
        }

        $this->showForm = false;
    }

    public function deleteRole(int $id, RbacService $rbac, TenantContext $tenant): void
    {
        $org  = $tenant->getOrganization();
        $role = Role::where('organization_id', $org->id)->findOrFail($id);
        $rbac->deleteRole($role, $org);
        session()->flash('success', 'تم حذف الدور');
    }

    public function render(TenantContext $tenant)
    {
        $org   = $tenant->getOrganization();
        $roles = Role::where('organization_id', $org->id)->withCount('modelRoles')->get();
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');

        return view('livewire.roles.role-manager', compact('roles', 'permissions'))
            ->layout('layouts.app', ['title' => __('nav.roles')]);
    }
}
