<div>
    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        @foreach([
            ['label' => 'المؤسسات', 'value' => $stats['total_orgs'], 'color' => 'blue'],
            ['label' => 'نشطة', 'value' => $stats['active_orgs'], 'color' => 'green'],
            ['label' => 'مدفوعات معلقة', 'value' => $stats['pending_payments'], 'color' => 'yellow'],
            ['label' => 'المستخدمون', 'value' => $stats['total_users'], 'color' => 'purple'],
        ] as $card)
        <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
            <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
            <p class="text-3xl font-black text-{{ $card['color'] }}-600 mt-1">{{ number_format($card['value'] ?? 0) }}</p>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Pending Payments --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">مدفوعات تنتظر الموافقة</h3>
                <a href="{{ route('admin.subscriptions') }}" wire:navigate class="text-sm text-primary-600 hover:underline">عرض الكل</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($pendingPayments as $p)
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-gray-800">{{ $p['org'] }}</p>
                        <p class="text-xs text-gray-400">{{ $p['submitted_at'] }}</p>
                    </div>
                    <span class="font-bold text-green-700">{{ number_format($p['amount']) }} {{ $p['currency'] }}</span>
                </div>
                @empty
                <div class="p-6 text-center text-gray-400 text-sm">لا توجد مدفوعات معلقة</div>
                @endforelse
            </div>
        </div>

        {{-- Recent Organizations --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">آخر المؤسسات المسجلة</h3>
                <a href="{{ route('admin.organizations') }}" wire:navigate class="text-sm text-primary-600 hover:underline">عرض الكل</a>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recentOrgs as $org)
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-gray-800">{{ $org['name'] }}</p>
                        <p class="text-xs text-gray-400">{{ $org['date'] }} · {{ $org['plan'] }}</p>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                        {{ $org['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ $org['status'] === 'active' ? 'نشطة' : $org['status'] }}
                    </span>
                </div>
                @empty
                <div class="p-6 text-center text-gray-400 text-sm">لا توجد مؤسسات</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
