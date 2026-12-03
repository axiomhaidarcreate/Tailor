<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use App\Models\Plan;
use App\Services\OrganizationService;
use Illuminate\Support\Facades\Auth;

class Register extends Component
{
    // Personal info
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    // Organization info
    public string $org_name = '';
    public string $org_slug = '';
    public string $currency = 'YER';

    // Plan selection
    public ?int $selectedPlanId = null;

    public int $step = 1;

    public function mount(): void
    {
        $defaultPlan = Plan::where('is_active', true)->orderBy('sort_order')->orderBy('price')->first();
        $this->selectedPlanId = $defaultPlan?->id;
    }

    protected function rules(): array
    {
        if ($this->step === 1) {
            return [
                'name'     => ['required', 'string', 'max:100'],
                'email'    => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'min:8', 'confirmed'],
            ];
        }

        if ($this->step === 2) {
            return [
                'org_name' => ['required', 'string', 'max:150'],
                'org_slug' => ['required', 'string', 'max:60', 'unique:organizations,slug', 'regex:/^[a-z0-9\-]+$/'],
                'currency' => ['required', 'in:YER,SAR,USD'],
            ];
        }

        return [
            'selectedPlanId' => ['required', 'exists:plans,id'],
        ];
    }

    protected array $messages = [
        'name.required'           => 'الاسم مطلوب',
        'email.required'          => 'البريد الإلكتروني مطلوب',
        'email.unique'            => 'هذا البريد الإلكتروني مستخدم مسبقاً',
        'password.min'            => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
        'password.confirmed'      => 'كلمتا المرور غير متطابقتين',
        'org_name.required'       => 'اسم المؤسسة مطلوب',
        'org_slug.required'       => 'معرّف المؤسسة مطلوب',
        'org_slug.unique'         => 'هذا المعرّف مستخدم مسبقاً',
        'org_slug.regex'          => 'المعرّف يجب أن يحتوي على أحرف صغيرة وأرقام وشرطة فقط',
        'selectedPlanId.required' => 'يرجى اختيار الباقة',
    ];

    public function updatedOrgName(string $value): void
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9\-]/', '-', str_replace(' ', '-', $value)));
        $slug = preg_replace('/-+/', '-', trim($slug, '-'));
        if ($slug !== '') {
            $this->org_slug = $slug;
        }
    }

    public function updatedOrgSlug(string $value): void
    {
        $this->org_slug = strtolower(trim($value));
    }

    public function nextStep(): void
    {
        $this->validate();
        $this->step++;
    }

    public function prevStep(): void
    {
        $this->step--;
    }

    public function register(OrganizationService $service): void
    {
        $this->validate();

        $user = \App\Models\User::create([
            'name'     => $this->name,
            'email'    => $this->email,
            'password' => bcrypt($this->password),
            'locale'   => 'ar',
        ]);

        $service->createOrganization($user, [
            'name'     => $this->org_name,
            'slug'     => $this->org_slug,
            'currency' => $this->currency,
            'plan_id'  => $this->selectedPlanId,
        ]);

        Auth::login($user);
        session()->regenerate();

        $this->redirect(route('dashboard'));
    }

    public function render()
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->orderBy('price')->get();

        return view('livewire.auth.register', compact('plans'))
            ->layout('layouts.auth');
    }
}
