<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">إدارة خطط الاشتراك</h2>
        <button wire:click="openCreate"
                class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            + خطة جديدة
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    @if(!$showForm)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($plans as $plan)
        <div class="bg-white rounded-xl shadow-sm border {{ $plan->is_active ? 'border-gray-100' : 'border-gray-200 opacity-60' }} p-5">
            <div class="flex justify-between items-start mb-3">
                <h3 class="font-bold text-gray-800 text-lg">{{ $plan->name }}</h3>
                <button wire:click="togglePlan({{ $plan->id }})" class="text-xs {{ $plan->is_active ? 'text-red-500' : 'text-green-600' }} hover:underline">
                    {{ $plan->is_active ? 'تعطيل' : 'تفعيل' }}
                </button>
            </div>
            <p class="text-3xl font-black text-primary-700 mb-3">{{ number_format($plan->price) }} <span class="text-sm font-normal text-gray-500">{{ $plan->currency }} / شهر</span></p>
            <ul class="text-sm text-gray-600 space-y-1 mb-4">
                <li>• {{ $plan->max_shops }} محل · {{ $plan->max_branches }} فرع · {{ $plan->max_employees }} موظف</li>
                @if($plan->trial_days > 0)<li class="text-blue-600">• تجربة {{ $plan->trial_days }} يوم</li>@endif
            </ul>
            <div class="text-xs text-gray-400">{{ $plan->durations->count() }} مدة متاحة</div>
            <button wire:click="editPlan({{ $plan->id }})" class="mt-3 w-full text-center text-sm text-primary-600 hover:underline font-medium">تعديل</button>
        </div>
        @endforeach
    </div>
    @endif

    @if($showForm)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <h3 class="font-bold text-gray-700 mb-5">{{ $editingId ? 'تعديل الخطة' : 'خطة جديدة' }}</h3>
        <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">اسم الخطة <span class="text-red-500">*</span></label>
                <input wire:model="name" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">السعر الشهري</label>
                <input wire:model="price" type="number" min="0" step="0.01" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">عدد المحلات</label>
                <input wire:model="max_shops" type="number" min="1" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">عدد الفروع</label>
                <input wire:model="max_branches" type="number" min="1" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">عدد الموظفين</label>
                <input wire:model="max_employees" type="number" min="1" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">أيام التجربة</label>
                <input wire:model="trial_days" type="number" min="0" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div class="flex items-center gap-3">
                <input wire:model="is_active" type="checkbox" id="is_active" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                <label for="is_active" class="text-sm font-medium text-gray-700">خطة نشطة</label>
            </div>
        </div>
        <div class="flex gap-3 mt-6">
            <button wire:click="$set('showForm', false)" class="border border-gray-300 text-gray-700 font-semibold px-5 py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
            <button wire:click="savePlan" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors" wire:loading.attr="disabled">
                <span wire:loading.remove>{{ $editingId ? 'تحديث الخطة' : 'إنشاء الخطة' }}</span>
                <span wire:loading>جارٍ الحفظ...</span>
            </button>
        </div>
    </div>
    @endif
</div>
