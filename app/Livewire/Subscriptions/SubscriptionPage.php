<?php

namespace App\Livewire\Subscriptions;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Plan;
use App\Models\PlanDuration;
use App\Services\SubscriptionService;
use App\Services\TenantContext;

class SubscriptionPage extends Component
{
    use WithFileUploads;

    public ?int $selectedPlanId = null;
    public ?int $selectedDurationId = null;
    public $proofFile = null;
    public string $paymentMethod = 'bank_transfer';
    public string $referenceNumber = '';
    public string $paymentNotes = '';
    public bool $showPaymentForm = false;

    public function selectPlan(int $planId): void
    {
        $this->selectedPlanId = $planId;
        $this->selectedDurationId = null;
        $this->showPaymentForm = false;
    }

    public function selectDuration(int $durationId): void
    {
        $this->selectedDurationId = $durationId;
        $this->showPaymentForm = true;
    }

    public function uploadProof(SubscriptionService $service, TenantContext $tenant): void
    {
        $this->validate([
            'proofFile'          => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'selectedDurationId' => ['required', 'exists:plan_durations,id'],
            'paymentMethod'      => ['required', 'string', 'max:50'],
        ], [
            'proofFile.required' => 'يرجى إرفاق صورة أو ملف إثبات الدفع',
        ]);

        $org = $tenant->getOrganization();
        $duration = PlanDuration::where('is_active', true)->findOrFail($this->selectedDurationId);

        $payment = $service->requestSubscription($org, $duration, [
            'payment_method'   => $this->paymentMethod,
            'reference_number' => $this->referenceNumber ?: null,
            'notes'            => $this->paymentNotes ?: null,
            'currency'         => $org->currency ?? 'YER',
        ]);

        // Store file privately
        $path = $this->proofFile->store('proofs/org-' . $org->id, 'private');
        $payment->proofs()->create([
            'file_path'     => $path,
            'original_name' => $this->proofFile->getClientOriginalName(),
            'mime_type'     => $this->proofFile->getMimeType(),
            'file_size'     => $this->proofFile->getSize(),
        ]);

        session()->flash('success', 'تم رفع إثبات الدفع بنجاح. سيتم مراجعته من قِبل الإدارة.');
        $this->reset(['proofFile', 'referenceNumber', 'paymentNotes', 'showPaymentForm']);
    }

    public function render(TenantContext $tenant)
    {
        $org   = $tenant->getOrganization();
        $plans = Plan::where('is_active', true)->with(['durations' => fn ($q) => $q->where('is_active', true), 'features'])->orderBy('sort_order')->orderBy('price')->get();
        $sub   = $org?->subscription()->with('plan', 'planDuration')->latest()->first();

        $selectedPlan = $this->selectedPlanId
            ? $plans->find($this->selectedPlanId)
            : null;

        return view('livewire.subscriptions.subscription-page', compact('plans', 'sub', 'selectedPlan'))
            ->layout('layouts.app', ['title' => __('nav.subscriptions')]);
    }
}
