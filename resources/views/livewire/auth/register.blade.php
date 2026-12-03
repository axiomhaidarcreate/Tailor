<div class="p-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-2">إنشاء حساب جديد</h2>

    {{-- Steps indicator --}}
    <div class="flex items-center gap-2 mb-6">
        @foreach([1 => 'معلوماتك', 2 => 'مؤسستك', 3 => 'الباقة'] as $num => $label)
        <div class="flex items-center gap-1.5 {{ !$loop->last ? 'flex-1' : '' }}">
            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ $step >= $num ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-500' }}">{{ $num }}</div>
            <span class="text-xs sm:text-sm {{ $step >= $num ? 'text-primary-700 font-semibold' : 'text-gray-400' }}">{{ $label }}</span>
            @if(!$loop->last)
            <div class="flex-1 h-0.5 {{ $step > $num ? 'bg-primary-400' : 'bg-gray-200' }}"></div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Step 1: Personal Info --}}
    @if($step === 1)
    <form wire:submit="nextStep" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">الاسم الكامل</label>
            <input wire:model="name" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('name') border-red-400 @enderror" placeholder="أحمد محمد">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني</label>
            <input wire:model="email" type="email" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('email') border-red-400 @enderror" placeholder="you@example.com">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">كلمة المرور</label>
            <input wire:model="password" type="password" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('password') border-red-400 @enderror" placeholder="8 أحرف على الأقل">
            @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">تأكيد كلمة المرور</label>
            <input wire:model="password_confirmation" type="password" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="أعد إدخال كلمة المرور">
        </div>
        <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg transition-colors cursor-pointer">
            التالي →
        </button>
    </form>
    @endif

    {{-- Step 2: Organization Info --}}
    @if($step === 2)
    <form wire:submit="nextStep" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">اسم المؤسسة / المحل</label>
            <input wire:model.live="org_name" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('org_name') border-red-400 @enderror" placeholder="محل الخياط">
            @error('org_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">معرّف المؤسسة (URL)</label>
            <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-primary-500 @error('org_slug') border-red-400 @enderror" dir="ltr">
                <span class="px-3 py-2.5 bg-gray-50 text-gray-500 text-xs border-r border-gray-300">tailorcloud.app/</span>
                <input wire:model="org_slug" type="text" class="flex-1 px-3 py-2.5 outline-none text-sm" placeholder="my-shop">
            </div>
            @error('org_slug')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">العملة الافتراضية</label>
            <select wire:model="currency" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                <option value="YER">ريال يمني (YER)</option>
                <option value="SAR">ريال سعودي (SAR)</option>
                <option value="USD">دولار أمريكي (USD)</option>
            </select>
        </div>

        <div class="flex gap-3">
            <button type="button" wire:click="prevStep" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer">
                ← رجوع
            </button>
            <button type="submit" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg transition-colors cursor-pointer">
                التالي: اختيار الباقة →
            </button>
        </div>
    </form>
    @endif

    {{-- Step 3: Select Plan --}}
    @if($step === 3)
    <form wire:submit="register" class="space-y-4">
        <p class="text-sm text-gray-600">اختر الباقة المناسبة لنشاطك (تشمل فترة تجريبية مجانية):</p>

        <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
            @foreach($plans as $plan)
            <label class="block border-2 rounded-xl p-3.5 cursor-pointer transition-all {{ (int)$selectedPlanId === $plan->id ? 'border-primary-600 bg-primary-50/50' : 'border-gray-200 hover:border-gray-300' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <input type="radio" wire:model="selectedPlanId" value="{{ $plan->id }}" class="text-primary-600 focus:ring-primary-500">
                        <div>
                            <span class="font-bold text-gray-800">{{ $plan->name }}</span>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $plan->max_shops }} محل · {{ $plan->max_branches }} فرع · {{ $plan->max_employees }} موظف
                                @if($plan->trial_days > 0) · تجربة {{ $plan->trial_days }} يوم @endif
                            </p>
                        </div>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="font-black text-primary-700 text-base">
                            {{ (float)$plan->price == 0 ? 'مجاني' : number_format($plan->price) . ' ' . $plan->currency }}
                        </span>
                        @if((float)$plan->price > 0)
                        <span class="block text-[11px] text-gray-400">شهرياً</span>
                        @endif
                    </div>
                </div>
            </label>
            @endforeach
        </div>
        @error('selectedPlanId')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

        <div class="flex gap-3 pt-2">
            <button type="button" wire:click="prevStep" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer">
                ← رجوع
            </button>
            <button type="submit" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg transition-colors cursor-pointer" wire:loading.attr="disabled">
                <span wire:loading.remove>✓ إنشاء الحساب</span>
                <span wire:loading>جارٍ الإنشاء...</span>
            </button>
        </div>
    </form>
    @endif

    <p class="mt-5 text-center text-sm text-gray-600">
        لديك حساب بالفعل؟
        <a href="{{ route('login') }}" wire:navigate class="text-primary-600 font-semibold hover:underline">تسجيل الدخول</a>
    </p>
</div>
