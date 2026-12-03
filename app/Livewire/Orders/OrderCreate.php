<?php

namespace App\Livewire\Orders;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Services\OrderService;
use App\Services\TenantContext;
use App\Models\Customer;
use App\Models\CustomerMeasurement;
use App\Models\Employee;
use App\Models\Service;
use App\Models\Branch;
use App\Models\OrganizationMember;
use App\Models\User;

class OrderCreate extends Component
{
    use WithFileUploads;

    public int $step = 1;

    // Step 1 — Basic Info
    public ?int $customer_id = null;
    public ?int $branch_id = null;
    public ?int $assigned_tailor_id = null;
    public string $due_date = '';
    public string $notes = '';
    public string $customerSearch = '';
    public array $customerResults = [];
    public ?array $selectedCustomer = null;

    // Step 2 — Items
    public array $items = [];

    // Step 3 — Payment
    public string $advance_amount = '0';
    public ?int $payment_method_id = null;

    public function mount(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $this->branch_id = $org?->shops()->first()?->branches()->first()?->id;

        $prefillCustomerId = request()->integer('customer_id');
        $prefillMeasurementId = request()->integer('measurement_id');

        if ($prefillCustomerId && $org) {
            $customer = Customer::where('organization_id', $org->id)->find($prefillCustomerId);
            if ($customer) {
                $this->selectedCustomer = ['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone];
                $this->customer_id = $customer->id;
                $this->customerSearch = $customer->name;
            }
        }

        $this->items[] = [
            'service_id'              => null,
            'customer_measurement_id' => $prefillMeasurementId ?: null,
            'description'             => '',
            'quantity'                => 1,
            'unit_price'              => '0',
            'notes'                   => '',
        ];
    }

    public function addItem(): void
    {
        $this->items[] = [
            'service_id'              => null,
            'customer_measurement_id' => null,
            'description'             => '',
            'quantity'                => 1,
            'unit_price'              => '0',
            'notes'                   => '',
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function searchCustomers(TenantContext $tenant): void
    {
        $org = $tenant->getOrganization();
        $this->customerResults = Customer::where('organization_id', $org->id)
            ->where(function ($q) {
                $q->where('name', 'like', "%{$this->customerSearch}%")
                  ->orWhere('phone', 'like', "%{$this->customerSearch}%");
            })
            ->limit(8)
            ->get(['id', 'name', 'phone'])
            ->toArray();
    }

    public function selectCustomer(array $customer): void
    {
        $this->selectedCustomer = $customer;
        $this->customer_id = $customer['id'];
        $this->customerSearch = $customer['name'];
        $this->customerResults = [];
    }

    public function getTotal(): string
    {
        $total = '0';
        foreach ($this->items as $item) {
            $subtotal = bcmul((string)($item['quantity'] ?? 0), (string)($item['unit_price'] ?? 0), 2);
            $total = bcadd($total, $subtotal, 2);
        }
        return $total;
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'customer_id' => ['required', 'integer'],
                'branch_id'   => ['required', 'integer'],
            ], [
                'customer_id.required' => 'يجب اختيار العميل أولاً',
                'branch_id.required'   => 'يجب اختيار الفرع',
            ]);
        }
        $this->step++;
    }

    public function prevStep(): void
    {
        $this->step--;
    }

    public function saveOrder(OrderService $service, TenantContext $tenant): void
    {
        $this->validate([
            'customer_id'         => ['required', 'integer'],
            'branch_id'           => ['required', 'integer'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity'    => ['required', 'integer', 'min:1'],
            'items.*.unit_price'  => ['required', 'numeric', 'min:0'],
        ], [
            'items.*.description.required' => 'وصف القطعة مطلوب',
        ]);

        $org = $tenant->getOrganization();
        $user = auth()->user();
        $branch = Branch::where('organization_id', $org->id)->findOrFail($this->branch_id);

        $order = $service->createOrder($org, $user, [
            'customer_id'            => $this->customer_id,
            'shop_id'                => $branch->shop_id,
            'branch_id'              => $branch->id,
            'assigned_tailor_id'     => $this->assigned_tailor_id ?: null,
            'expected_delivery_date' => $this->due_date ?: null,
            'notes'                  => $this->notes ?: null,
            'advance_paid'           => $this->advance_amount ?: 0,
            'payment_method_id'      => $this->payment_method_id ?: null,
            'items'                  => array_map(fn ($i) => [
                'description'             => $i['description'],
                'quantity'                => (int) $i['quantity'],
                'unit_price'              => $i['unit_price'],
                'customer_measurement_id' => $i['customer_measurement_id'] ?: null,
                'notes'                   => $i['notes'] ?: null,
                'services'                => !empty($i['service_id']) ? [[
                    'service_id' => (int) $i['service_id'],
                    'price'      => $i['unit_price'],
                ]] : [],
            ], $this->items),
        ]);

        session()->flash('success', 'تم إنشاء الطلب رقم ' . $order->order_number . ($this->assigned_tailor_id ? ' وتحويله إلى الخياط' : '') . ' بنجاح');
        $this->redirect(route('orders.show', $order->id));
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $branches = Branch::where('organization_id', $org->id)->get();
        $services = Service::where('organization_id', $org->id)->where('is_active', true)->get();
        $paymentMethods = \App\Models\PaymentMethod::where('is_active', true)->get();

        $tailors = User::whereIn('id', OrganizationMember::where('organization_id', $org->id)->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $customerMeasurements = $this->customer_id
            ? CustomerMeasurement::with('template')->where('customer_id', $this->customer_id)->latest()->get()
            : collect();

        return view('livewire.orders.order-create', compact('branches', 'services', 'paymentMethods', 'tailors', 'customerMeasurements'))
            ->layout('layouts.app', ['title' => 'إنشاء طلب جديد']);
    }
}
