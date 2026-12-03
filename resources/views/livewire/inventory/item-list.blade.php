<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.inventory') }}</h2>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    {{-- Search --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <input wire:model.live.debounce.400ms="search" type="search" placeholder="بحث في المخزون..."
               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الصنف</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الوحدة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الكمية</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الحد الأدنى</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($items as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-semibold text-gray-800">{{ $item->name }}</td>
                    <td class="px-5 py-3 text-gray-500">{{ $item->unit }}</td>
                    <td class="px-5 py-3 font-bold {{ $item->quantity <= ($item->reorder_level ?? 0) ? 'text-red-600' : 'text-gray-800' }}">
                        {{ $item->quantity }}
                    </td>
                    <td class="px-5 py-3 text-gray-500">{{ $item->reorder_level ?? '—' }}</td>
                    <td class="px-5 py-3">
                        @if($item->quantity <= ($item->reorder_level ?? 0))
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">منخفض</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">متوفر</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <button wire:click="openAdjust({{ $item->id }})" class="text-xs text-primary-600 hover:underline font-medium">تعديل</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">لا توجد أصناف في المخزون</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100">{{ $items->links() }}</div>
    </div>

    {{-- Adjust Modal --}}
    @if($showAdjustModal)
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" wire:click.self="closeAdjust">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">تعديل المخزون</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">النوع</label>
                    <select wire:model="adjustType" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg">
                        <option value="in">إضافة (وارد)</option>
                        <option value="out">خصم (صادر)</option>
                        <option value="adjust">تعديل يدوي</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الكمية</label>
                    <input wire:model="adjustQuantity" type="number" min="1" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">السبب</label>
                    <input wire:model="adjustReason" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg" placeholder="سبب التعديل...">
                </div>
            </div>
            <div class="flex gap-3 mt-5">
                <button wire:click="closeAdjust" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button wire:click="saveAdjust" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg">تأكيد</button>
            </div>
        </div>
    </div>
    @endif
</div>
