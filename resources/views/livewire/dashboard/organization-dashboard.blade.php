<div>
    {{-- Subscription Banner --}}
    @if($subscriptionInfo)
    <div class="bg-white rounded-xl shadow-sm border border-primary-100 p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="text-2xl">💳</span>
            <div>
                <p class="text-sm text-gray-700">
                    الباقة الحالية: <strong class="text-primary-700">{{ $subscriptionInfo['plan_name'] }}</strong>
                    ({{ (float)$subscriptionInfo['price'] == 0 ? 'مجاني' : number_format($subscriptionInfo['price']) . ' ' . $subscriptionInfo['currency'] }})
                </p>
                <p class="text-xs text-gray-500">
                    الحالة: {{ ['active' => 'نشط', 'trial' => 'فترة تجريبية', 'expired' => 'منتهي', 'grace_period' => 'فترة سماح', 'pending' => 'قيد المراجعة'][$subscriptionInfo['status']] ?? $subscriptionInfo['status'] }}
                    @if($subscriptionInfo['ends_at']) · ينتهي في {{ $subscriptionInfo['ends_at'] }} @endif
                </p>
            </div>
        </div>
        <a href="{{ route('subscription.index') }}" wire:navigate
           class="bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold px-4 py-2 rounded-lg transition-colors">
            عرض أسعار الباقات / ترقية
        </a>
    </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        {{-- Total Orders --}}
        <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">إجمالي الطلبات</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_orders'] ?? 0) }}</p>
            </div>
        </div>

        {{-- Pending Orders --}}
        <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
            <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">قيد التنفيذ</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['pending_orders'] ?? 0) }}</p>
            </div>
        </div>

        {{-- Customers --}}
        <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">العملاء</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['total_customers'] ?? 0) }}</p>
            </div>
        </div>

        {{-- Revenue --}}
        <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
            <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">إيرادات الشهر</p>
                <p class="text-2xl font-bold text-gray-800">{{ number_format($stats['revenue_month'] ?? 0) }}</p>
            </div>
        </div>
    </div>

    {{-- Recent Orders Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800">آخر الطلبات</h3>
            <a href="{{ route('orders.index') }}" wire:navigate class="text-sm text-primary-600 hover:underline font-medium">عرض الكل</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">رقم الطلب</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">العميل</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">المبلغ</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">تاريخ الاستلام</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($recentOrders as $order)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3 font-mono font-semibold text-primary-700">
                            <a href="{{ route('orders.show', $order['id']) }}" wire:navigate class="hover:underline">
                                {{ $order['order_number'] }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-gray-700">{{ $order['customer'] ?? '—' }}</td>
                        <td class="px-5 py-3 font-semibold text-gray-800">{{ number_format($order['total']) }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                  style="background-color: {{ $order['status_color'] ?? '#6B7280' }}22; color: {{ $order['status_color'] ?? '#6B7280' }}">
                                {{ $order['status'] ?? '—' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $order['due_date'] ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            لا توجد طلبات بعد
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
