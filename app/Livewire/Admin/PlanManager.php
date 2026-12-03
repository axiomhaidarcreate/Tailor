<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Plan;
use App\Models\PlanDuration;

class PlanManager extends Component
{
    public bool $showForm = false;
    public ?int $editingId = null;

    // Plan fields
    public string $name = '';
    public string $slug = '';
    public string $description = '';
    public string $price = '0';
    public int $max_shops = 1;
    public int $max_branches = 1;
    public int $max_employees = 5;
    public int $max_orders_per_month = 100;
    public string $storage_limit_mb = '500';
    public bool $is_active = true;
    public int $trial_days = 14;

    public function openCreate(): void
    {
        $this->reset(['name', 'slug', 'description', 'price', 'max_shops', 'max_branches', 'max_employees', 'is_active']);
        $this->editingId = null;
        $this->showForm = true;
    }

    public function editPlan(int $id): void
    {
        $plan = Plan::findOrFail($id);
        $this->editingId = $id;
        $this->name = $plan->name;
        $this->slug = $plan->slug;
        $this->description = $plan->description ?? '';
        $this->price = (string) $plan->price;
        $this->max_shops = $plan->max_shops;
        $this->max_branches = $plan->max_branches;
        $this->max_employees = $plan->max_employees;
        $this->max_orders_per_month = $plan->max_orders_per_month ?? 100;
        $this->storage_limit_mb = (string) ($plan->storage_limit_mb ?? '500');
        $this->is_active = $plan->is_active;
        $this->trial_days = $plan->trial_days ?? 14;
        $this->showForm = true;
    }

    public function savePlan(): void
    {
        $this->validate([
            'name'           => ['required', 'string', 'max:100'],
            'price'          => ['required', 'numeric', 'min:0'],
            'max_shops'      => ['required', 'integer', 'min:1'],
            'max_branches'   => ['required', 'integer', 'min:1'],
            'max_employees'  => ['required', 'integer', 'min:1'],
        ]);

        $data = [
            'name'                  => $this->name,
            'slug'                  => $this->slug ?: \Illuminate\Support\Str::slug($this->name),
            'description'           => $this->description,
            'price'                 => $this->price,
            'max_shops'             => $this->max_shops,
            'max_branches'          => $this->max_branches,
            'max_employees'         => $this->max_employees,
            'max_orders_per_month'  => $this->max_orders_per_month,
            'storage_limit_mb'      => $this->storage_limit_mb,
            'is_active'             => $this->is_active,
            'trial_days'            => $this->trial_days,
        ];

        if ($this->editingId) {
            Plan::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'تم تحديث الخطة بنجاح');
        } else {
            Plan::create($data);
            session()->flash('success', 'تم إنشاء الخطة بنجاح');
        }

        $this->showForm = false;
    }

    public function togglePlan(int $id): void
    {
        $plan = Plan::findOrFail($id);
        $plan->update(['is_active' => !$plan->is_active]);
    }

    public function render()
    {
        $plans = Plan::with('durations')->orderBy('sort_order')->orderBy('price')->get();
        return view('livewire.admin.plan-manager', compact('plans'))
            ->layout('layouts.app', ['title' => 'إدارة خطط الاشتراك']);
    }
}
