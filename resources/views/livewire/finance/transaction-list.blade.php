<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.finance') }}</h2>
        <a href="{{ route('finance.create') }}" wire:navigate
           class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            + معاملة جديدة
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-green-50 border border-green-200 rounded-xl p-4">
            <p class="text-sm text-green-700">إجمالي الإيرادات</p>
            <p class="text-2xl font-bold text-green-800 mt-1">{{ number_format($summary['income'], 2) }}</p>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4">
            <p class="text-sm text-red-700">إجمالي المصروفات</p>
            <p class="text-2xl font-bold text-red-800 mt-1">{{ number_format($summary['expense'], 2) }}</p>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
            <p class="text-sm text-blue-700">صافي الربح</p>
            <p class="text-2xl font-bold {{ $summary['balance'] >= 0 ? 'text-blue-800' : 'text-red-800' }} mt-1">
                {{ number_format($summary['balance'], 2) }}
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <div class="grid grid-cols-3 gap-3">
            <select wire:model.live="type" class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                <option value="">كل المعاملات</option>
                <option value="income">إيرادات</option>
                <option value="expense">مصروفات</option>
            </select>
            <input wire:model.live="dateFrom" type="date" class="px-4 py-2 border border-gray-300 rounded-lg text-sm">
            <input wire:model.live="dateTo" type="date" class="px-4 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">التاريخ</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الوصف</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">النوع</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الحساب</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">المبلغ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($transactions as $tx)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 text-gray-500">{{ $tx->transaction_date->format('Y/m/d') }}</td>
                    <td class="px-5 py-3 text-gray-700">{{ $tx->description }}</td>
                    <td class="px-5 py-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $tx->type === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $tx->type === 'income' ? 'إيراد' : 'مصروف' }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-gray-500">{{ $tx->account?->name ?? '—' }}</td>
                    <td class="px-5 py-3 font-semibold {{ $tx->type === 'income' ? 'text-green-700' : 'text-red-700' }}">
                        {{ $tx->type === 'income' ? '+' : '-' }}{{ number_format($tx->amount, 2) }}
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-400">لا توجد معاملات</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100">{{ $transactions->links() }}</div>
    </div>
</div>
