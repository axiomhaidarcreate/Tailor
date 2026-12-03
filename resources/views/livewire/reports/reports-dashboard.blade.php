<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.reports') }}</h2>
        <div class="flex gap-2">
            @foreach(['week' => 'هذا الأسبوع', 'month' => 'هذا الشهر', 'year' => 'هذه السنة'] as $val => $label)
            <button wire:click="$set('period', '{{ $val }}')"
                    class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $period === $val ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                {{ $label }}
            </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        @foreach([
            ['label' => 'الطلبات', 'value' => number_format($data['orders_count']), 'color' => 'blue'],
            ['label' => 'الإيرادات', 'value' => number_format($data['revenue'], 2), 'color' => 'green'],
            ['label' => 'المصروفات', 'value' => number_format($data['expenses'], 2), 'color' => 'red'],
            ['label' => 'صافي الربح', 'value' => number_format($data['net'], 2), 'color' => 'primary'],
            ['label' => 'عملاء جدد', 'value' => $data['new_customers'], 'color' => 'purple'],
        ] as $card)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs font-medium text-gray-500 uppercase">{{ $card['label'] }}</p>
            <p class="text-2xl font-black text-{{ $card['color'] }}-700 mt-2">{{ $card['value'] }}</p>
        </div>
        @endforeach
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 text-sm text-blue-800">
        <strong>💡 تلميح:</strong> استخدم صفحة التقارير لتصدير البيانات إلى Excel. المزيد من التقارير التفصيلية قادمة.
    </div>
</div>
