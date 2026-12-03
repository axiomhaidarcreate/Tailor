<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">إدارة الاشتراكات والمدفوعات</h2>
        <div class="flex gap-2">
            @foreach(['pending' => 'معلق', 'approved' => 'مقبول', 'rejected' => 'مرفوض', '' => 'الكل'] as $val => $label)
            <button wire:click="$set('statusFilter', '{{ $val }}')"
                    class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $statusFilter === $val ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                {{ $label }}
            </button>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">المؤسسة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الخطة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">المبلغ</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">التاريخ</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($payments as $payment)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-semibold text-gray-800">{{ $payment->organization?->name ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $payment->planDuration?->plan?->name ?? '—' }}</td>
                    <td class="px-5 py-3 font-bold text-green-700">{{ number_format($payment->amount) }} {{ $payment->currency }}</td>
                    <td class="px-5 py-3">
                        @php $colors = ['pending' => 'yellow', 'approved' => 'green', 'rejected' => 'red']; @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $colors[$payment->status] ?? 'gray' }}-100 text-{{ $colors[$payment->status] ?? 'gray' }}-800">
                            {{ ['pending' => 'معلق', 'approved' => 'مقبول', 'rejected' => 'مرفوض'][$payment->status] ?? $payment->status }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-gray-500">{{ $payment->created_at->format('Y/m/d') }}</td>
                    <td class="px-5 py-3 flex gap-2">
                        @if($payment->status === 'pending')
                        <button wire:click="approvePayment({{ $payment->id }})"
                                class="text-xs text-green-700 hover:text-green-900 font-semibold border border-green-300 px-2.5 py-1 rounded-lg hover:bg-green-50 transition-colors">
                            ✓ قبول
                        </button>
                        <button wire:click="openReject({{ $payment->id }})"
                                class="text-xs text-red-600 hover:text-red-800 font-semibold border border-red-300 px-2.5 py-1 rounded-lg hover:bg-red-50 transition-colors">
                            ✗ رفض
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">لا توجد مدفوعات</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100">{{ $payments->links() }}</div>
    </div>

    {{-- Reject Modal --}}
    @if($showModal)
    <div class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" wire:click.self="$set('showModal', false)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">رفض الدفعة</h3>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">سبب الرفض <span class="text-red-500">*</span></label>
                <textarea wire:model="rejectReason" rows="3" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg resize-none focus:ring-2 focus:ring-red-400" placeholder="أذكر سبب الرفض..."></textarea>
                @error('rejectReason')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3 mt-5">
                <button wire:click="$set('showModal', false)" class="flex-1 border border-gray-300 text-gray-700 font-semibold py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button wire:click="rejectPayment" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-semibold py-2.5 rounded-lg">تأكيد الرفض</button>
            </div>
        </div>
    </div>
    @endif
</div>
