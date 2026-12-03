<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    <h2 class="text-2xl font-bold text-gray-800 mb-6">{{ __('nav.subscriptions') }}</h2>

    {{-- Current Subscription --}}
    @if($sub)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-gray-800">الباقة الحالية: <span class="text-primary-700">{{ $sub->plan?->name }}</span></h3>
                @php $endDate = $sub->status === 'trial' ? $sub->trial_ends_at : $sub->expires_at; @endphp
                <p class="text-sm text-gray-500 mt-1">
                    {{ $sub->starts_at?->format('Y/m/d') ?? '—' }} — {{ $endDate?->format('Y/m/d') ?? '—' }}
                </p>
                <p class="text-sm mt-1.5">
                    الحالة:
                    @php $colors = ['active' => 'green', 'trial' => 'blue', 'expired' => 'red', 'grace_period' => 'yellow', 'pending' => 'orange']; @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $colors[$sub->status] ?? 'gray' }}-100 text-{{ $colors[$sub->status] ?? 'gray' }}-800">
                        {{ ['active' => 'نشط', 'trial' => 'تجريبي', 'expired' => 'منتهي', 'grace_period' => 'فترة سماح', 'pending' => 'قيد المراجعة'][$sub->status] ?? $sub->status }}
                    </span>
                </p>
            </div>
            @if($endDate && $endDate->isFuture() && now()->diffInDays($endDate) <= 7)
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700 font-semibold">
                ⚠️ ينتهي الاشتراك خلال {{ (int) now()->diffInDays($endDate) }} أيام
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Plans --}}
    <h3 class="text-lg font-bold text-gray-800 mb-4">الباقات المتاحة والأسعار</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach($plans as $plan)
        <div class="bg-white rounded-xl border-2 {{ $selectedPlanId === $plan->id ? 'border-primary-500 ring-2 ring-primary-100' : 'border-gray-100' }} shadow-sm p-5 cursor-pointer transition-all hover:border-primary-300"
             wire:click="selectPlan({{ $plan->id }})">
            <div class="flex items-center justify-between">
                <h4 class="font-bold text-gray-800 text-lg">{{ $plan->name }}</h4>
                @if($plan->is_featured)
                <span class="text-[11px] bg-primary-100 text-primary-700 font-bold px-2 py-0.5 rounded-full">الأكثر طلباً</span>
                @endif
            </div>
            <p class="text-2xl font-black text-primary-700 mt-2">
                {{ (float)$plan->price == 0 ? 'مجاني' : number_format($plan->price) . ' ' . $plan->currency }}
                @if((float)$plan->price > 0)<span class="text-xs font-normal text-gray-500">/ شهر</span>@endif
            </p>
            <ul class="mt-4 space-y-1.5 text-sm text-gray-600">
                <li>✓ حتى {{ $plan->max_shops }} محل</li>
                <li>✓ حتى {{ $plan->max_branches }} فرع</li>
                <li>✓ حتى {{ $plan->max_employees }} موظف</li>
                @if($plan->trial_days > 0)<li class="text-blue-600">✓ فترة تجريبية {{ $plan->trial_days }} يوم</li>@endif
            </ul>
        </div>
        @endforeach
    </div>

    {{-- Duration & Upload --}}
    @if($selectedPlan)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-bold text-gray-700 mb-4">اختر مدة الاشتراك لباقة: {{ $selectedPlan->name }}</h3>
        <div class="flex flex-wrap gap-3 mb-5">
            @forelse($selectedPlan->durations as $dur)
            <button wire:click="selectDuration({{ $dur->id }})" type="button"
                    class="px-4 py-2.5 rounded-lg border-2 font-semibold text-sm transition-all cursor-pointer {{ $selectedDurationId === $dur->id ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-gray-200 text-gray-700 hover:border-gray-300' }}">
                {{ $dur->label_ar ?? ($dur->duration_days . ' يوم') }}
                <span class="font-black text-primary-700 mr-2">{{ number_format($dur->price) }} {{ $selectedPlan->currency }}</span>
                @if($dur->discount_percent > 0)<span class="text-green-600 text-xs">وفّر {{ (int)$dur->discount_percent }}%</span>@endif
            </button>
            @empty
            <p class="text-sm text-gray-500">لا توجد مدد اشتراك مدفوعة لهذه الباقة (باقة مجانية).</p>
            @endforelse
        </div>

        @if($showPaymentForm)
        <div class="border-t border-gray-100 pt-5">
            <h4 class="font-semibold text-gray-700 mb-3">رفع إثبات الدفع</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">طريقة الدفع</label>
                    <select wire:model="paymentMethod" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm">
                        <option value="bank_transfer">حوالة بنكية / صرافة</option>
                        <option value="cash">نقداً</option>
                        <option value="kuraimi">الكريمي</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">رقم الحوالة / المرجع</label>
                    <input wire:model="referenceNumber" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm" placeholder="رقم السند أو الحوالة...">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">صورة أو ملف PDF للتحويل <span class="text-red-500">*</span></label>
                    <input wire:model="proofFile" type="file" accept=".jpg,.jpeg,.png,.pdf"
                           class="w-full text-sm text-gray-600 border border-gray-300 rounded-lg p-2">
                    @error('proofFile')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ملاحظات</label>
                    <textarea wire:model="paymentNotes" rows="2" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg resize-none" placeholder="ملاحظات إضافية..."></textarea>
                </div>
            </div>
            <button wire:click="uploadProof" type="button" class="mt-4 bg-green-600 hover:bg-green-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors cursor-pointer" wire:loading.attr="disabled">
                <span wire:loading.remove>📤 رفع إثبات الدفع</span>
                <span wire:loading>جارٍ الرفع...</span>
            </button>
        </div>
        @endif
    </div>
    @endif
</div>
