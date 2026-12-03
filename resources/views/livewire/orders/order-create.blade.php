<div>
    {{-- Steps --}}
    <div class="mb-8">
        <div class="flex items-center gap-4">
            @foreach([1 => 'معلومات الطلب', 2 => 'القطع والأسعار', 3 => 'الدفعة المقدمة'] as $num => $label)
            <div class="flex items-center gap-2 {{ !$loop->last ? 'flex-1' : '' }}">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold {{ $step >= $num ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-500' }}">
                    {{ $step > $num ? '✓' : $num }}
                </div>
                <span class="text-sm {{ $step >= $num ? 'text-primary-700 font-semibold' : 'text-gray-400' }} hidden sm:block">{{ $label }}</span>
                @if(!$loop->last)
                    <div class="flex-1 h-0.5 {{ $step > $num ? 'bg-primary-400' : 'bg-gray-200' }}"></div>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- Step 1: Basic Info --}}
    @if($step === 1)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-5">معلومات الطلب</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- Customer Search --}}
            <div class="col-span-2 relative" x-data>
                <label class="block text-sm font-medium text-gray-700 mb-1">العميل <span class="text-red-500">*</span></label>
                <input wire:model.live.debounce.300ms="customerSearch"
                       wire:input="searchCustomers"
                       type="text"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
                       placeholder="ابحث بالاسم أو رقم الهاتف...">
                @if(count($customerResults))
                <div class="absolute z-10 w-full bg-white border border-gray-200 rounded-lg shadow-lg mt-1 max-h-48 overflow-y-auto">
                    @foreach($customerResults as $c)
                    <button type="button" wire:click="selectCustomer({{ json_encode($c) }})"
                            class="w-full text-right px-4 py-2.5 hover:bg-primary-50 text-sm flex items-center justify-between">
                        <span class="font-medium">{{ $c['name'] }}</span>
                        <span class="text-gray-400 text-xs">{{ $c['phone'] }}</span>
                    </button>
                    @endforeach
                </div>
                @endif
                @if($selectedCustomer)
                <p class="mt-1 text-xs text-green-600">✓ تم اختيار: {{ $selectedCustomer['name'] }}</p>
                @endif
            </div>

            {{-- Branch --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الفرع</label>
                <select wire:model="branch_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Assign Tailor --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تحويل إلى الخياط</label>
                <select wire:model="assigned_tailor_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <option value="">— اختر الخياط (اختياري) —</option>
                    @foreach($tailors as $tailor)
                        <option value="{{ $tailor->id }}">{{ $tailor->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Due Date --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تاريخ الاستلام</label>
                <input wire:model="due_date" type="date" min="{{ date('Y-m-d') }}"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>

            {{-- Notes --}}
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">ملاحظات</label>
                <textarea wire:model="notes" rows="3"
                          class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 resize-none"
                          placeholder="أي ملاحظات إضافية..."></textarea>
            </div>
        </div>
        <div class="flex justify-end mt-6">
            <button type="button" wire:click="nextStep" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors">
                التالي →
            </button>
        </div>
    </div>
    @endif

    {{-- Step 2: Items --}}
    @if($step === 2)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-bold text-gray-800">القطع والأسعار</h3>
            <button type="button" wire:click="addItem"
                    class="inline-flex items-center gap-2 text-sm text-primary-600 hover:text-primary-800 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                إضافة قطعة
            </button>
        </div>

        <div class="space-y-4">
            @foreach($items as $i => $item)
            <div class="border border-gray-200 rounded-lg p-4" wire:key="item-{{ $i }}">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الخدمة</label>
                        <select wire:model="items.{{ $i }}.service_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                            <option value="">اختر...</option>
                            @foreach($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">القياس المرتبط</label>
                        <select wire:model="items.{{ $i }}.customer_measurement_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                            <option value="">بدون قياس</option>
                            @foreach($customerMeasurements as $cm)
                                <option value="{{ $cm->id }}">{{ $cm->template?->name_ar }} {{ $cm->label ? "({$cm->label})" : '' }} — {{ $cm->created_at->format('Y/m/d') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الوصف <span class="text-red-500">*</span></label>
                        <input wire:model="items.{{ $i }}.description" type="text"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500"
                               placeholder="تفاصيل القطعة...">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الكمية</label>
                        <input wire:model.live="items.{{ $i }}.quantity" type="number" min="1"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">السعر</label>
                        <input wire:model.live="items.{{ $i }}.unit_price" type="number" min="0" step="0.01"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div class="flex items-end">
                        @if(count($items) > 1)
                        <button type="button" wire:click="removeItem({{ $i }})"
                                class="w-full px-3 py-2 text-red-500 hover:text-red-700 border border-red-200 hover:border-red-400 rounded-lg text-sm transition-colors">
                            حذف
                        </button>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Total --}}
        <div class="mt-5 flex justify-end">
            <div class="bg-gray-50 rounded-lg px-6 py-3">
                <span class="text-gray-600">الإجمالي: </span>
                <span class="text-2xl font-bold text-primary-700">{{ number_format($this->getTotal(), 2) }}</span>
            </div>
        </div>

        <div class="flex gap-3 justify-between mt-6">
            <button type="button" wire:click="prevStep" class="border border-gray-300 text-gray-700 font-semibold px-5 py-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                ← رجوع
            </button>
            <button type="button" wire:click="nextStep" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors">
                التالي →
            </button>
        </div>
    </div>
    @endif

    {{-- Step 3: Payment --}}
    @if($step === 3)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-5">الدفعة المقدمة</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">مبلغ الدفعة المقدمة</label>
                <input wire:model="advance_amount" type="number" min="0" step="0.01"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">طريقة الدفع</label>
                <select wire:model="payment_method_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <option value="">بدون دفع مسبق</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Summary --}}
        <div class="mt-6 bg-gray-50 rounded-lg p-4 space-y-2">
            <div class="flex justify-between text-sm">
                <span class="text-gray-600">إجمالي الطلب</span>
                <span class="font-bold">{{ number_format($this->getTotal(), 2) }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-gray-600">الدفعة المقدمة</span>
                <span class="font-semibold text-green-700">{{ number_format($advance_amount, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm border-t border-gray-200 pt-2 mt-2">
                <span class="text-gray-700 font-semibold">المتبقي</span>
                <span class="font-bold text-red-600">{{ number_format(bcsub($this->getTotal(), $advance_amount ?: '0', 2), 2) }}</span>
            </div>
        </div>

        <div class="flex gap-3 justify-between mt-6">
            <button type="button" wire:click="prevStep" class="border border-gray-300 text-gray-700 font-semibold px-5 py-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                ← رجوع
            </button>
            <button type="button" wire:click="saveOrder" wire:loading.attr="disabled"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold px-8 py-2.5 rounded-lg transition-colors flex items-center gap-2">
                <span wire:loading.remove>✓ حفظ الطلب</span>
                <span wire:loading>جارٍ الحفظ...</span>
            </button>
        </div>
    </div>
    @endif
</div>
