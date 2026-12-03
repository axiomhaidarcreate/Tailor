<div>
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">الطلبات</h2>
            <p class="text-sm text-gray-500 mt-0.5">إدارة وتتبع جميع طلبات الخياطة</p>
        </div>
        @can('orders.create')
        <a href="{{ route('orders.create') }}" wire:navigate
           class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            طلب جديد
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input wire:model.live.debounce.400ms="search" type="search"
                   placeholder="بحث برقم الطلب أو اسم العميل..."
                   class="col-span-2 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm">

            <select wire:model.live="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm">
                <option value="">كل الحالات</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->key }}">{{ $st->label_ar }}</option>
                @endforeach
            </select>

            <select wire:model.live="perPage" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm">
                <option value="15">15 لكل صفحة</option>
                <option value="30">30 لكل صفحة</option>
                <option value="50">50 لكل صفحة</option>
            </select>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">رقم الطلب</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">العميل</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الفرع</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">المبلغ</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">تاريخ الاستلام</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3">
                            <a href="{{ route('orders.show', $order->id) }}" wire:navigate
                               class="font-mono font-semibold text-primary-700 hover:underline">
                                {{ $order->order_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-gray-700">{{ $order->customer?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-500 text-xs">{{ $order->branch?->name ?? '—' }}</td>
                        <td class="px-5 py-3 font-semibold">{{ number_format($order->total_amount) }}</td>
                        <td class="px-5 py-3">
                            @php $st = $statusMap->get($order->current_status); @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                  style="background-color: {{ $st?->color ?? '#6B7280' }}22; color: {{ $st?->color ?? '#6B7280' }}">
                                {{ $st?->label_ar ?? $order->current_status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $order->expected_delivery_date?->format('Y/m/d') ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('orders.show', $order->id) }}" wire:navigate
                               class="text-primary-600 hover:text-primary-800 font-medium text-xs">
                                عرض
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-gray-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            لا توجد طلبات مطابقة
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">
            {{ $orders->links() }}
        </div>
    </div>
</div>
