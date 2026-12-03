<div>
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.customers') }}</h2>
        </div>
        @can('customers.create')
        <a href="{{ route('customers.create') }}" wire:navigate
           class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            عميل جديد
        </a>
        @endcan
    </div>

    {{-- Search --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <input wire:model.live.debounce.400ms="search" type="search"
               placeholder="بحث بالاسم أو الهاتف أو البريد الإلكتروني..."
               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الاسم</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الهاتف</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الطلبات</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">تاريخ التسجيل</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($customers as $customer)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center font-bold text-primary-700 text-xs">
                                    {{ mb_substr($customer->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800">{{ $customer->name }}</p>
                                    @if($customer->email)<p class="text-xs text-gray-400">{{ $customer->email }}</p>@endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-gray-600 font-mono">{{ $customer->phone ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                {{ $customer->orders_count }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $customer->created_at->format('Y/m/d') }}</td>
                        <td class="px-5 py-3 flex items-center gap-3">
                            <a href="{{ route('customers.show', $customer->id) }}" wire:navigate class="text-primary-600 hover:underline text-xs font-medium">عرض</a>
                            <a href="{{ route('customers.edit', $customer->id) }}" wire:navigate class="text-gray-500 hover:text-gray-700 text-xs font-medium">تعديل</a>
                            <a href="{{ route('measurements.record', $customer->id) }}" wire:navigate class="text-indigo-600 hover:underline text-xs font-medium">قياسات</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-gray-400">
                            لا يوجد عملاء. <a href="{{ route('customers.create') }}" wire:navigate class="text-primary-600 hover:underline">أضف أول عميل</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">
            {{ $customers->links() }}
        </div>
    </div>
</div>
