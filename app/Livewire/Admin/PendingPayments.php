<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;

class PendingPayments extends Component
{
    use WithPagination;

    public string $statusFilter = 'pending';
    public bool $showModal = false;
    public ?int $paymentId = null;
    public string $rejectReason = '';

    public function approvePayment(int $paymentId, SubscriptionService $service): void
    {
        $payment = SubscriptionPayment::with('subscription.organization')->findOrFail($paymentId);
        $service->approvePayment($payment, auth()->id());
        session()->flash('success', 'تم تفعيل الاشتراك بنجاح');
    }

    public function openReject(int $paymentId): void
    {
        $this->paymentId = $paymentId;
        $this->showModal = true;
    }

    public function rejectPayment(SubscriptionService $service): void
    {
        $this->validate(['rejectReason' => ['required', 'string', 'min:5']]);

        $payment = SubscriptionPayment::findOrFail($this->paymentId);
        $service->rejectPayment($payment, auth()->id(), $this->rejectReason);

        $this->showModal = false;
        $this->rejectReason = '';
        session()->flash('success', 'تم رفض الدفعة وإشعار المؤسسة');
    }

    public function render()
    {
        $payments = SubscriptionPayment::with(['organization', 'planDuration.plan', 'proofs'])
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.pending-payments', compact('payments'))
            ->layout('layouts.app', ['title' => 'إدارة الاشتراكات']);
    }
}
