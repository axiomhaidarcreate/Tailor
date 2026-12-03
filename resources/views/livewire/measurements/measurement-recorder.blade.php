<div>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('customers.show', $customer->id) }}" wire:navigate class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h2 class="text-xl font-bold text-gray-800">📏 قياسات — {{ $customer->name }}</h2>
        </div>

        @if($canManageTemplates)
        <a href="{{ route('measurements.templates') }}" wire:navigate
           class="inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold px-4 py-2 rounded-lg text-sm transition-colors">
            ⚙️ إدارة أنواع وحقول القياسات
        </a>
        @endif
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">
        ✓ {{ session('success') }}
    </div>
    @endif

    @error('values')
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-5 text-sm">
        {{ $message }}
    </div>
    @enderror

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <h3 class="font-bold text-gray-800 text-lg">تسجيل قياسات جديدة</h3>
                @if($template && $canManageTemplates)
                <button type="button" wire:click="openAddFieldModal"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold bg-primary-50 text-primary-700 hover:bg-primary-100 px-3 py-1.5 rounded-lg transition-colors">
                    + إضافة حقل جديد لهذا النوع
                </button>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">نوع القياسات</label>
                    <select wire:model.live="templateId" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        @foreach($templates as $t)
                            <option value="{{ $t->id }}">{{ $t->name_ar }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">تسمية القياس (اختياري)</label>
                    <input wire:model="label" type="text"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm"
                           placeholder="مثال: ثوب العيد / صيف 2026">
                </div>
            </div>

            @if($template)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
                @foreach($template->fields as $field)
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3">
                    <label for="field-{{ $field->id }}" class="block text-sm font-bold text-gray-800 mb-1.5">
                        {{ $field->field_label_ar }}
                        @if($field->unit)
                            <span class="text-xs font-normal text-gray-500">({{ $field->unit }})</span>
                        @endif
                        @if($field->is_required)
                            <span class="text-red-500">*</span>
                        @endif
                    </label>
                    <input id="field-{{ $field->id }}"
                           wire:model="values.{{ $field->id }}"
                           type="number" step="0.25" min="0"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm font-mono focus:ring-2 focus:ring-primary-500"
                           placeholder="0">
                </div>
                @endforeach
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">ملاحظات</label>
                <textarea wire:model="notes" rows="2" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg resize-none focus:ring-2 focus:ring-primary-500 text-sm" placeholder="ملاحظات على القياسات..."></textarea>
            </div>

            <div class="flex flex-wrap gap-3">
                <button wire:click="save" type="button"
                        class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-6 py-2.5 rounded-lg transition-colors cursor-pointer"
                        wire:loading.attr="disabled">
                    <span wire:loading.remove>✓ حفظ القياسات</span>
                    <span wire:loading>جارٍ الحفظ...</span>
                </button>
                @if($canCreateOrder)
                <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" wire:navigate
                   class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold px-5 py-2.5 rounded-lg transition-colors text-sm">
                    ✂️ إنشاء طلب وتحويله للخياط
                </a>
                @endif
            </div>
            @else
            <div class="text-center py-8 text-gray-500 text-sm">
                لا توجد قوالب قياسات نشطة. <a href="{{ route('measurements.templates') }}" wire:navigate class="text-primary-600 font-semibold hover:underline">أنشئ قالباً جديداً من هنا</a>.
            </div>
            @endif
        </div>

        {{-- History --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="font-bold text-gray-800 mb-4">سجل القياسات السابقة</h3>
            <div class="space-y-3">
                @forelse($history as $h)
                <div class="border border-gray-200 rounded-xl p-3.5 text-sm bg-gray-50/50">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-primary-700">
                            {{ $h->template?->name_ar ?? 'قياس' }}
                            @if($h->label) <span class="text-gray-600 font-normal">({{ $h->label }})</span> @endif
                        </span>
                        <span class="text-xs text-gray-400">{{ $h->created_at->format('Y/m/d') }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 text-xs">
                        @foreach($h->values as $val)
                        <div class="flex justify-between bg-white px-2 py-1 rounded border border-gray-100">
                            <span class="text-gray-600">{{ $val->field?->field_label_ar }}:</span>
                            <span class="font-bold font-mono text-gray-800">{{ rtrim(rtrim((string)$val->value, '0'), '.') }} {{ $val->field?->unit }}</span>
                        </div>
                        @endforeach
                    </div>
                    @if($h->notes)<p class="text-xs text-gray-500 mt-2">{{ $h->notes }}</p>@endif
                    @if($canCreateOrder)
                    <div class="mt-2.5 pt-2 border-t border-gray-200 flex justify-end">
                        <a href="{{ route('orders.create', ['customer_id' => $customer->id, 'measurement_id' => $h->id]) }}" wire:navigate
                           class="text-xs font-bold text-green-700 hover:text-green-900 hover:underline">
                            ✂️ تحويل لطلب خياط ←
                        </a>
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-sm text-gray-400 text-center py-6">لا توجد قياسات مسبقة</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Quick Add Field Modal --}}
    @if($showAddFieldModal)
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" wire:click.self="$set('showAddFieldModal', false)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">إضافة حقل قياس جديد</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">اسم الحقل <span class="text-red-500">*</span></label>
                    <input wire:model="newFieldLabelAr" type="text"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                           placeholder="مثال: محيط الرقبة / عرض الكتف">
                    @error('newFieldLabelAr')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الوحدة</label>
                    <select wire:model="newFieldUnit" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="cm">سنتيمتر (cm)</option>
                        <option value="inch">بوصة (inch)</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input wire:model="newFieldRequired" type="checkbox" class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                    <span class="text-sm text-gray-700">حقل إجباري</span>
                </label>
            </div>
            <div class="flex gap-3 mt-6">
                <button type="button" wire:click="$set('showAddFieldModal', false)" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button type="button" wire:click="addFieldToTemplate" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg">إضافة الحقل</button>
            </div>
        </div>
    </div>
    @endif
</div>
