<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm font-medium">
        ✓ {{ session('success') }}
    </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('orders.index') }}" wire:navigate class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h2 class="text-xl font-bold text-gray-800">طلب رقم: <span class="font-mono text-primary-700">{{ $order->order_number }}</span></h2>
                <p class="text-sm text-gray-500">{{ $order->created_at->format('Y/m/d — H:i') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php $currentSt = $statusMap->get($order->current_status); @endphp
            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold"
                  style="background-color: {{ $currentSt?->color ?? '#6B7280' }}22; color: {{ $currentSt?->color ?? '#6B7280' }}">
                {{ $currentSt?->label_ar ?? $order->current_status }}
            </span>

            {{-- Tailor Quick Actions --}}
            @if($isAssignedTailor && !in_array($order->current_status, ['ready_for_delivery', 'delivered', 'cancelled']))
                @if(in_array($order->current_status, ['new', 'measurements', 'cutting']))
                <button wire:click="startSewing" type="button"
                        class="bg-amber-500 hover:bg-amber-600 text-white font-semibold px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer">
                    🧵 بدء الخياطة
                </button>
                @endif

                <button wire:click="markReadyForManager"
                        wire:confirm="هل أنت متأكد من إتمام الخياطة وإرسال إشعار لمدير المحل بأن الطلب جاهز؟"
                        type="button"
                        class="bg-green-600 hover:bg-green-700 text-white font-bold px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer">
                    ✅ الطلب جاهز — إرسال لمدير المحل
                </button>
            @endif

            @if($canChangeAnyStatus)
            <button wire:click="openStatusModal" type="button"
                    class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer">
                تغيير الحالة
            </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Main Content --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Customer Info --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-bold text-gray-700 mb-3">معلومات العميل</h3>
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center font-bold text-primary-700">
                            {{ mb_substr($order->customer?->name ?? '؟', 0, 1) }}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">{{ $order->customer?->name ?? 'عميل محذوف' }}</p>
                            <p class="text-sm text-gray-500">{{ $order->customer?->phone }}</p>
                        </div>
                    </div>
                    @if($order->notes || $order->fabric_notes)
                    <div class="text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-3 py-2">
                        @if($order->notes)<p><strong>ملاحظات:</strong> {{ $order->notes }}</p>@endif
                        @if($order->fabric_notes)<p><strong>القماش:</strong> {{ $order->fabric_notes }}</p>@endif
                    </div>
                    @endif
                </div>
            </div>

            {{-- Order Items + Measurements --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-700">القطع المطلوبة والمقاسات</h3>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2.5 text-right font-medium text-gray-500">الوصف والقياسات</th>
                            <th class="px-4 py-2.5 text-right font-medium text-gray-500">الكمية</th>
                            <th class="px-4 py-2.5 text-right font-medium text-gray-500">السعر</th>
                            <th class="px-4 py-2.5 text-right font-medium text-gray-500">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($order->items as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-bold text-gray-800">{{ $item->description }}</p>
                                @if($item->notes)<p class="text-xs text-gray-500 mt-0.5">{{ $item->notes }}</p>@endif

                                @if($item->measurement)
                                <div class="mt-2 bg-indigo-50/70 border border-indigo-100 rounded-lg p-2.5">
                                    <p class="text-xs font-bold text-indigo-800 mb-1.5">
                                        📏 المقاسات ({{ $item->measurement->template?->name_ar ?? 'قياس' }}):
                                    </p>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs">
                                        @foreach($item->measurement->values as $val)
                                        <div class="bg-white px-2 py-1 rounded border border-indigo-100 flex justify-between">
                                            <span class="text-gray-600">{{ $val->field?->field_label_ar }}:</span>
                                            <span class="font-bold font-mono text-gray-900">{{ rtrim(rtrim((string)$val->value, '0'), '.') }} {{ $val->field?->unit }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 align-top">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-gray-600 align-top">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 font-semibold align-top">{{ number_format($item->total_price ?? ($item->quantity * $item->unit_price), 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t border-gray-100">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-left font-semibold text-gray-700">الإجمالي</td>
                            <td class="px-4 py-3 font-bold text-primary-700 text-lg">{{ number_format($order->total_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-left text-sm text-gray-500">المدفوع</td>
                            <td class="px-4 py-2 text-sm text-green-700 font-semibold">{{ number_format($order->advance_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-left text-sm font-semibold text-gray-700">المتبقي</td>
                            <td class="px-4 py-2 font-bold text-red-600">{{ number_format($order->remaining_balance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Fallback: Customer Latest Measurements if no measurement linked directly to items --}}
            @if($order->items->every(fn($i) => !$i->measurement) && $order->customer && $order->customer->measurements->isNotEmpty())
            @php $latestMeas = $order->customer->measurements->sortByDesc('id')->first(); @endphp
            <div class="bg-white rounded-xl border border-indigo-100 shadow-sm p-5">
                <h3 class="font-bold text-indigo-800 mb-3">📏 أحدث قياسات مسجلة للعميل ({{ $latestMeas->template?->name_ar }})</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    @foreach($latestMeas->values as $val)
                    <div class="bg-indigo-50/50 px-3 py-2 rounded-lg border border-indigo-100 flex justify-between">
                        <span class="text-gray-700 font-medium">{{ $val->field?->field_label_ar }}:</span>
                        <span class="font-bold font-mono text-gray-900">{{ rtrim(rtrim((string)$val->value, '0'), '.') }} {{ $val->field?->unit }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="space-y-5">
            {{-- Order Info & Tailor Transfer --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-bold text-gray-700 mb-3">تفاصيل الطلب والخياط</h3>
                <dl class="space-y-2.5 text-sm mb-4">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">الفرع</dt>
                        <dd class="font-medium">{{ $order->branch?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">تاريخ الاستلام</dt>
                        <dd class="font-medium">{{ $order->expected_delivery_date?->format('Y/m/d') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">الخياط المسؤول</dt>
                        <dd class="font-bold text-primary-700">{{ $order->tailor?->name ?? 'غير محوّل بعد' }}</dd>
                    </div>
                </dl>

                @if($canManageOrder)
                <div class="pt-3 border-t border-gray-100">
                    <label class="block text-xs font-medium text-gray-500 mb-1.5">تحويل الطلب إلى حساب خياط</label>
                    <div class="flex gap-2">
                        <select wire:model="selectedTailorId" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">اختر الخياط...</option>
                            @foreach($tailors as $tailor)
                                <option value="{{ $tailor->id }}">{{ $tailor->name }}</option>
                            @endforeach
                        </select>
                        <button wire:click="assignTailor" type="button"
                                class="bg-green-600 hover:bg-green-700 text-white font-semibold px-3 py-2 rounded-lg text-xs cursor-pointer">
                            تحويل
                        </button>
                    </div>
                </div>
                @endif
            </div>

            {{-- Status Timeline --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-bold text-gray-700 mb-4">سجل الحالات</h3>
                <div class="space-y-3">
                    @forelse($order->statusHistory as $h)
                    @php $hst = $statusMap->get($h->to_status); @endphp
                    <div class="flex gap-3">
                        <div class="w-2 h-2 mt-2 rounded-full bg-primary-400 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm font-semibold text-gray-700">{{ $hst?->label_ar ?? $h->to_status }}</p>
                            <p class="text-xs text-gray-400">{{ $h->changedBy?->name }} · {{ $h->created_at?->diffForHumans() }}</p>
                            @if($h->notes)<p class="text-xs text-gray-500 mt-0.5">{{ $h->notes }}</p>@endif
                        </div>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400">لا يوجد سجل حالات</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Status Modal (Manager Only) --}}
    @if($showStatusModal && $canChangeAnyStatus)
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" wire:click.self="closeStatusModal">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">تغيير حالة الطلب</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الحالة الجديدة</label>
                    <select wire:model="newStatusKey" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="">اختر الحالة...</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->key }}">{{ $st->label_ar }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ملاحظة (اختياري)</label>
                    <textarea wire:model="statusNote" rows="2" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg resize-none focus:ring-2 focus:ring-primary-500" placeholder="سبب التغيير..."></textarea>
                </div>
            </div>
            <div class="flex gap-3 mt-5">
                <button wire:click="closeStatusModal" type="button" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button wire:click="updateStatus" type="button" class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-lg transition-colors">تأكيد</button>
            </div>
        </div>
    </div>
    @endif
</div>
