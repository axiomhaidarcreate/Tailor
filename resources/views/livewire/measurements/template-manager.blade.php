<div>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('measurements.index') }}" wire:navigate class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">⚙️ إدارة أنواع وحقول القياسات</h2>
                <p class="text-sm text-gray-500 mt-0.5">أضف وعدّل أنواع الملابس وحقول القياسات الخاصة بمحلك بكل سهولة</p>
            </div>
        </div>
        <button wire:click="openCreateModal" type="button"
                class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm transition-colors cursor-pointer">
            + إضافة نوع قياس جديد
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-5 text-sm">⚠️ {{ session('error') }}</div>
    @endif

    {{-- Templates Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($templates as $tpl)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">{{ $tpl->name_ar }}</h3>
                    <p class="text-xs text-gray-400">الوحدة الافتراضية: {{ $tpl->unit }} · {{ $tpl->fields->count() }} حقل</p>
                </div>
                <div class="flex items-center gap-2">
                    <button wire:click="toggleTemplate({{ $tpl->id }})" type="button"
                            class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $tpl->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500' }}">
                        {{ $tpl->is_active ? 'نشط' : 'معطّل' }}
                    </button>
                    <button wire:click="openAddField({{ $tpl->id }})" type="button"
                            class="text-xs bg-primary-50 text-primary-700 hover:bg-primary-100 font-semibold px-3 py-1 rounded-lg">
                        + حقل
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($tpl->fields as $field)
                <div class="inline-flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 text-sm">
                    <span class="font-medium text-gray-800">{{ $field->field_label_ar }}</span>
                    <span class="text-xs text-gray-400">({{ $field->unit }})</span>
                    <button wire:click="deleteField({{ $field->id }})"
                            wire:confirm="هل تريد حذف حقل {{ $field->field_label_ar }}؟"
                            type="button"
                            class="text-red-400 hover:text-red-600 font-bold text-xs mr-1" title="حذف الحقل">✕</button>
                </div>
                @endforeach
            </div>

            @if($activeTemplateId === $tpl->id)
            <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap gap-2 items-center">
                <input wire:model="newFieldLabelAr" type="text" placeholder="اسم الحقل الجديد..."
                       class="flex-1 min-w-[160px] px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                <select wire:model="newFieldUnit" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="cm">cm</option>
                    <option value="inch">inch</option>
                </select>
                <button wire:click="saveNewField" type="button" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-4 py-2 rounded-lg text-sm">حفظ</button>
                <button wire:click="$set('activeTemplateId', null)" type="button" class="text-gray-500 hover:text-gray-700 text-sm px-2">إلغاء</button>
            </div>
            @error('newFieldLabelAr')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @endif
        </div>
        @empty
        <div class="col-span-2 bg-white rounded-xl p-10 text-center text-gray-400">
            لا توجد قوالب قياسات بعد. اضغط على "+ إضافة نوع قياس جديد" للبدء.
        </div>
        @endforelse
    </div>

    {{-- Create Template Modal --}}
    @if($showCreateModal)
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" wire:click.self="$set('showCreateModal', false)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl p-6 max-h-[90vh] overflow-y-auto">
            <h3 class="text-lg font-bold text-gray-800 mb-4">إنشاء نوع قياس جديد</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">اسم النوع <span class="text-red-500">*</span></label>
                    <input wire:model="nameAr" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="مثال: بدلة رجالي / فستان سهرة">
                    @error('nameAr')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الوحدة</label>
                    <select wire:model="unit" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="cm">سنتيمتر (cm)</option>
                        <option value="inch">بوصة (inch)</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between mb-2">
                <label class="text-sm font-bold text-gray-700">حقول القياس</label>
                <button wire:click="addDraftField" type="button" class="text-xs text-primary-600 hover:underline font-semibold">+ إضافة حقل</button>
            </div>

            <div class="space-y-2 mb-5">
                @foreach($fields as $idx => $f)
                <div class="flex gap-2 items-center" wire:key="draft-{{ $idx }}">
                    <input wire:model="fields.{{ $idx }}.label_ar" type="text" placeholder="اسم الحقل (مثل: الطول، الكتف...)"
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <select wire:model="fields.{{ $idx }}.unit" class="px-2.5 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="cm">cm</option>
                        <option value="inch">inch</option>
                    </select>
                    @if(count($fields) > 1)
                    <button wire:click="removeDraftField({{ $idx }})" type="button" class="text-red-500 hover:text-red-700 px-2 font-bold">✕</button>
                    @endif
                </div>
                @endforeach
            </div>

            <div class="flex gap-3">
                <button wire:click="$set('showCreateModal', false)" type="button" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button wire:click="createTemplate" type="button" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg">حفظ النوع</button>
            </div>
        </div>
    </div>
    @endif
</div>
