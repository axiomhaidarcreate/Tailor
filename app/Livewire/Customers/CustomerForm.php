<?php

namespace App\Livewire\Customers;

use Livewire\Component;
use App\Models\Customer;
use App\Services\TenantContext;
use Illuminate\Validation\Rule;

class CustomerForm extends Component
{
    public ?Customer $customer = null;
    public bool $isEdit = false;

    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $gender = 'male';
    public string $notes = '';

    public function mount(?Customer $customer, TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();

        if ($customer && $customer->exists) {
            if (!$org || $customer->organization_id !== $org->id) {
                abort(403);
            }
            $this->isEdit = true;
            $this->customer = $customer;
            $this->name    = $customer->name;
            $this->phone   = $customer->phone ?? '';
            $this->email   = $customer->email ?? '';
            $this->gender  = $customer->gender ?? 'male';
            $this->notes   = $customer->notes ?? '';
        }
    }

    protected function rules(): array
    {
        $orgId = app(TenantContext::class)->getOrganizationId();

        $emailUnique = Rule::unique('customers', 'email')
            ->where(fn ($q) => $q->where('organization_id', $orgId)->whereNull('deleted_at'));

        if ($this->isEdit && $this->customer) {
            $emailUnique->ignore($this->customer->id);
        }

        return [
            'name'   => ['required', 'string', 'max:150'],
            'phone'  => ['nullable', 'string', 'max:30'],
            'email'  => ['nullable', 'email', $emailUnique],
            'gender' => ['in:male,female'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected array $messages = [
        'name.required' => 'اسم العميل مطلوب',
        'email.email'   => 'بريد إلكتروني غير صالح',
        'email.unique'  => 'هذا البريد الإلكتروني مستخدم لعميل آخر',
    ];

    public function save(TenantContext $tenant): void
    {
        $this->validate();
        $org = $tenant->getOrganization();

        if (!$org) {
            $this->addError('name', 'لم يتم تحديد المؤسسة النشطة.');
            return;
        }

        $data = [
            'name'            => $this->name,
            'phone'           => $this->phone ?: null,
            'email'           => $this->email ?: null,
            'gender'          => $this->gender,
            'notes'           => $this->notes ?: null,
            'organization_id' => $org->id,
            'currency'        => $org->currency ?? 'YER',
        ];

        if ($this->isEdit) {
            $this->customer->update($data);
            session()->flash('success', 'تم تحديث بيانات العميل بنجاح');
        } else {
            $customer = Customer::create($data);
            session()->flash('success', 'تم إضافة العميل بنجاح');
            $this->redirect(route('customers.show', $customer->id), navigate: true);
            return;
        }

        $this->redirect(route('customers.show', $this->customer->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.customers.customer-form')
            ->layout('layouts.app', ['title' => $this->isEdit ? 'تعديل العميل' : 'عميل جديد']);
    }
}
