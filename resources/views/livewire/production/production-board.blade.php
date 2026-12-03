<div>
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.production') }}</h2>
        <div class="flex gap-2">
            @foreach(['pending' => 'معلق', 'in_progress' => 'جارٍ', 'completed' => 'مكتمل', 'all' => 'الكل'] as $val => $label)
            <button wire:click="$set('filter', '{{ $val }}')"
                    class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $filter === $val ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                {{ $label }}
            </button>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الطلب</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">العميل</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">المهمة</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">المُعيَّن إليه</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الحالة</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($tasks as $task)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('orders.show', $task->order_id) }}" wire:navigate class="font-mono text-primary-700 hover:underline font-semibold">
                                {{ $task->order?->order_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 text-gray-700">{{ $task->order?->customer?->name }}</td>
                        <td class="px-5 py-3 text-gray-600">{{ $task->task_type ?? 'خياطة' }}</td>
                        <td class="px-5 py-3">
                            @if($task->assignee)
                                <span class="text-gray-700 font-medium">{{ $task->assignee->name }}</span>
                            @else
                                <select wire:change="assignTask({{ $task->id }}, $event.target.value)"
                                        class="text-sm px-2 py-1 border border-gray-300 rounded focus:ring-2 focus:ring-primary-500">
                                    <option value="">— تعيين خياط —</option>
                                    @foreach($tailors as $tailor)
                                        <option value="{{ $tailor->id }}">{{ $tailor->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            @php $colors = ['pending' => 'yellow', 'in_progress' => 'blue', 'completed' => 'green', 'cancelled' => 'red']; @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $colors[$task->status] ?? 'gray' }}-100 text-{{ $colors[$task->status] ?? 'gray' }}-800">
                                {{ ['pending' => 'معلق', 'in_progress' => 'جارٍ', 'completed' => 'مكتمل'][$task->status] ?? $task->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 flex gap-2">
                            @if($task->status !== 'completed')
                            <button wire:click="updateTaskStatus({{ $task->id }}, 'completed')"
                                    class="text-xs text-green-700 hover:text-green-900 font-medium">✓ إتمام</button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">لا توجد مهام</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">{{ $tasks->links() }}</div>
    </div>
</div>
