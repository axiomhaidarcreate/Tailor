<?php

namespace App\Livewire\Finance;

use Livewire\Component;
use App\Services\FinanceService;
use App\Services\TenantContext;
use App\Models\Account;
use App\Models\PaymentMethod;

class TransactionForm extends Component
{
    public string $type = 'income';
    public string $amount = '';
    public string $description = '';
    public string $transaction_date = '';
    public ?int $account_id = null;
    public ?int $payment_method_id = null;
    public string $reference_number = '';

    public function mount(): void
    {
        $this->transaction_date = now()->format('Y-m-d');
    }

    protected array $rules = [
        'type'               => ['required', 'in:income,expense,transfer'],
        'amount'             => ['required', 'numeric', 'min:0.01'],
        'description'        => ['required', 'string', 'max:500'],
        'transaction_date'   => ['required', 'date'],
        'account_id'         => ['required', 'exists:accounts,id'],
    ];

    protected array $messages = [
        'amount.required'      => 'المبلغ مطلوب',
        'description.required' => 'الوصف مطلوب',
        'account_id.required'  => 'يجب اختيار الحساب',
    ];

    public function save(FinanceService $service, TenantContext $tenant): void
    {
        $this->validate();
        $org = $tenant->getOrganization();

        $service->recordTransaction(auth()->user(), $org, [
            'type'             => $this->type,
            'amount'           => $this->amount,
            'description'      => $this->description,
            'transaction_date' => $this->transaction_date,
            'account_id'       => $this->account_id,
            'payment_method_id'=> $this->payment_method_id,
            'reference_number' => $this->reference_number ?: null,
        ]);

        session()->flash('success', 'تمت إضافة المعاملة المالية بنجاح');
        $this->redirect(route('finance.index'), navigate: true);
    }

    public function render(TenantContext $tenant)
    {
        $org = $tenant->getOrganization();
        $accounts       = Account::where('organization_id', $org->id)->where('is_active', true)->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('livewire.finance.transaction-form', compact('accounts', 'paymentMethods'))
            ->layout('layouts.app', ['title' => 'معاملة مالية جديدة']);
    }
}
