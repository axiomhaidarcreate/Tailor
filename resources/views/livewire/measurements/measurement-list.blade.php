<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.measurements') }}</h2>
            <p class="text-sm text-gray-500 mt-0.5">سجل قياسات العملاء</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('measurements.manage_templates')
            <a href="{{ route('measurements.templates') }}" wire:navigate
               class="inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold px-4 py-2.5 rounded-lg transition-colors text-sm">
                ⚙️ إدارة أنواع وحقول القياسات
            </a>
            @endcan
            @can('customers.view')
            <a href="{{ route('customers.index') }}" wire:navigate
               class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors text-sm">
                اختر عميلاً لتسجيل قياس
            </a>
            @endcan
        </div>
    </div>

    {{-- Search --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <input wire:model.live.debounce.400ms="search" type="search"
               placeholder="بحث باسم العميل أو رقم الهاتف..."
               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm">
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">العميل</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">القالب</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">بواسطة</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">التاريخ</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($measurements as $m)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-semibold text-gray-800">{{ $m->customer?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $m->template?->name_ar ?? $m->template?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $m->recorder?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $m->created_at->format('Y/m/d') }}</td>
                        <td class="px-5 py-3">
                            @if($m->customer)
                            <a href="{{ route('measurements.record', $m->customer_id) }}" wire:navigate
                               class="text-primary-600 hover:underline text-xs font-medium">عرض / تحديث</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-400">لا توجد قياسات مسجلة بعد</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">
            {{ $measurements->links() }}
        </div>
    </div>
</div>
