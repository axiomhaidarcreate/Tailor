<div>
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('customers.index') }}" wire:navigate class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h2 class="text-xl font-bold text-gray-800">{{ $customer->name }}</h2>
        <a href="{{ route('customers.edit', $customer->id) }}" wire:navigate class="text-sm text-primary-600 hover:underline font-medium">تعديل</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Info --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-14 h-14 bg-primary-100 rounded-full flex items-center justify-center text-2xl font-bold text-primary-700">
                    {{ mb_substr($customer->name, 0, 1) }}
                </div>
                <div>
                    <p class="font-bold text-gray-800">{{ $customer->name }}</p>
                    <p class="text-sm text-gray-500">{{ $customer->gender === 'female' ? 'أنثى' : 'ذكر' }}</p>
                </div>
            </div>
            <dl class="space-y-2.5 text-sm">
                @if($customer->phone)
                <div class="flex justify-between">
                    <dt class="text-gray-500">الهاتف</dt>
                    <dd class="font-mono font-medium">{{ $customer->phone }}</dd>
                </div>
                @endif
                @if($customer->email)
                <div class="flex justify-between">
                    <dt class="text-gray-500">البريد</dt>
                    <dd>{{ $customer->email }}</dd>
                </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-gray-500">منذ</dt>
                    <dd>{{ $customer->created_at->format('Y/m/d') }}</dd>
                </div>
            </dl>
            <div class="mt-4">
                <a href="{{ route('measurements.record', $customer->id) }}" wire:navigate
                   class="w-full text-center block bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold py-2 rounded-lg text-sm transition-colors">
                    📏 تسجيل قياسات
                </a>
            </div>
        </div>

        {{-- Orders --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <h3 class="font-bold text-gray-700">طلبات العميل ({{ $customer->orders->count() }})</h3>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($customer->orders as $order)
                <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                    <div>
                        <a href="{{ route('orders.show', $order->id) }}" wire:navigate
                           class="font-mono font-semibold text-primary-700 hover:underline">{{ $order->order_number }}</a>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $order->created_at->format('Y/m/d') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-semibold text-gray-700">{{ number_format($order->total_amount) }}</span>
                        @php $st = $statusMap->get($order->current_status); @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                              style="background-color: {{ $st?->color ?? '#6B7280' }}22; color: {{ $st?->color ?? '#6B7280' }}">
                            {{ $st?->label_ar ?? $order->current_status }}
                        </span>
                    </div>
                </div>
                @empty
                <div class="p-6 text-center text-gray-400 text-sm">لا توجد طلبات لهذا العميل بعد</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
