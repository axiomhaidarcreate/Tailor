<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">إدارة المؤسسات</h2>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <div class="grid grid-cols-2 gap-3">
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="بحث..." class="px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
            <select wire:model.live="statusFilter" class="px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                <option value="">كل الحالات</option>
                <option value="active">نشطة</option>
                <option value="suspended">معلقة</option>
                <option value="trial">تجريبية</option>
            </select>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">المؤسسة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الأعضاء</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الطلبات</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($orgs as $org)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3">
                        <p class="font-semibold text-gray-800">{{ $org->name }}</p>
                        <p class="text-xs text-gray-400 font-mono">{{ $org->slug }}</p>
                    </td>
                    <td class="px-5 py-3 text-gray-600">{{ $org->members_count }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $org->orders_count }}</td>
                    <td class="px-5 py-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $org->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $org->status === 'active' ? 'نشطة' : 'معلقة' }}
                        </span>
                    </td>
                    <td class="px-5 py-3 flex items-center gap-3">
                        <button wire:click="manageOrg({{ $org->id }})"
                                class="text-xs text-primary-600 hover:text-primary-800 font-semibold">إدارة المؤسسة</button>
                        @if($org->status === 'active')
                        <button wire:click="suspendOrg({{ $org->id }})" wire:confirm="هل تريد تعليق هذه المؤسسة؟"
                                class="text-xs text-red-600 hover:text-red-800 font-medium">تعليق</button>
                        @else
                        <button wire:click="reactivateOrg({{ $org->id }})"
                                class="text-xs text-green-600 hover:text-green-800 font-medium">تفعيل</button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-400">لا توجد مؤسسات</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100">{{ $orgs->links() }}</div>
    </div>
</div>
