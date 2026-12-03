<?php

namespace App\Livewire\Employees;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Employee;
use App\Models\OrganizationMember;
use App\Models\ModelRole;
use App\Models\User;
use App\Models\Role;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;

class EmployeeList extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showForm = false;
    public ?int $editingId = null;

    // Form fields
    public string $empName = '';
    public string $empEmail = '';
    public string $empPhone = '';
    public string $empPosition = '';
    public string $empPassword = '';
    public array $empRoles = [];

    public function openCreate(): void
    {
        $this->reset(['empName', 'empEmail', 'empPhone', 'empPosition', 'empPassword', 'empRoles']);
        $this->editingId = null;
        $this->showForm = true;
    }

    public function saveEmployee(TenantContext $tenant): void
    {
        $this->validate([
            'empName'     => ['required', 'string', 'max:150'],
            'empEmail'    => ['required', 'email', 'unique:users,email'],
            'empPassword' => ['required', 'min:8'],
        ], [
            'empName.required'     => 'اسم الموظف مطلوب',
            'empEmail.required'    => 'البريد الإلكتروني مطلوب',
            'empEmail.unique'      => 'هذا البريد الإلكتروني مستخدم مسبقاً',
            'empPassword.required' => 'كلمة المرور مطلوبة',
            'empPassword.min'      => 'كلمة المرور 8 أحرف على الأقل',
        ]);

        $org = $tenant->getOrganization();

        DB::transaction(function () use ($org) {
            $user = User::create([
                'name'      => $this->empName,
                'email'     => $this->empEmail,
                'password'  => bcrypt($this->empPassword),
                'locale'    => $org->default_language ?? 'ar',
                'is_active' => true,
            ]);

            Employee::create([
                'organization_id' => $org->id,
                'user_id'         => $user->id,
                'employee_number' => 'EMP-' . str_pad((string) (Employee::where('organization_id', $org->id)->count() + 1), 4, '0', STR_PAD_LEFT),
                'job_title'       => $this->empPosition ?: null,
                'currency'        => $org->currency ?? 'YER',
                'hire_date'       => now()->toDateString(),
                'status'          => 'active',
                'notes'           => $this->empPhone ? "هاتف: {$this->empPhone}" : null,
            ]);

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id'         => $user->id,
                'is_owner'        => false,
                'joined_at'       => now(),
            ]);

            foreach ($this->empRoles as $roleId) {
                ModelRole::create([
                    'model_type'      => User::class,
                    'model_id'        => $user->id,
                    'role_id'         => $roleId,
                    'organization_id' => $org->id,
                ]);
            }
        });

        $this->showForm = false;
        session()->flash('success', 'تم إضافة الموظف بنجاح');
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();

        $employees = Employee::with(['user'])
            ->where('organization_id', $org->id)
            ->when($this->search, fn ($q) => $q->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$this->search}%")))
            ->paginate(20);

        $roles = Role::where('organization_id', $org->id)->get();

        return view('livewire.employees.employee-list', compact('employees', 'roles'))
            ->layout('layouts.app', ['title' => __('nav.employees')]);
    }
}
