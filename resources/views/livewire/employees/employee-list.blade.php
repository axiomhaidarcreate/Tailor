<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.employees') }}</h2>
        <button wire:click="openCreate"
                class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            + موظف جديد
        </button>
    </div>

    {{-- Search --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <input wire:model.live.debounce.400ms="search" type="search" placeholder="بحث بالاسم..." class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
    </div>

    {{-- Table --}}
    @if(!$showForm)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الموظف</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">المنصب</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">الهاتف</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500">البريد الإلكتروني</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($employees as $emp)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center font-bold text-indigo-700 text-xs">
                                {{ mb_substr($emp->user?->name ?? '؟', 0, 1) }}
                            </div>
                            <span class="font-semibold text-gray-800">{{ $emp->user?->name }}</span>
                        </div>
                    </td>
                    <td class="px-5 py-3 text-gray-600">{{ $emp->job_title ?? '—' }}</td>
                    <td class="px-5 py-3 font-mono text-gray-500">{{ $emp->employee_number ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-500">{{ $emp->user?->email }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-gray-400">لا يوجد موظفون</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100">{{ $employees->links() }}</div>
    </div>
    @endif

    {{-- Add Employee Form --}}
    @if($showForm)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <h3 class="font-bold text-gray-700 mb-5">إضافة موظف جديد</h3>
        <form wire:submit="saveEmployee" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">الاسم <span class="text-red-500">*</span></label>
                    <input wire:model="empName" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('empName') border-red-400 @enderror">
                    @error('empName')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني <span class="text-red-500">*</span></label>
                    <input wire:model="empEmail" type="email" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('empEmail') border-red-400 @enderror">
                    @error('empEmail')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">كلمة المرور <span class="text-red-500">*</span></label>
                    <input wire:model="empPassword" type="password" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 @error('empPassword') border-red-400 @enderror">
                    @error('empPassword')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">المنصب</label>
                    <input wire:model="empPosition" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="خياط، محاسب، مدير...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الهاتف</label>
                    <input wire:model="empPhone" type="tel" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">الأدوار</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($roles as $role)
                        <label class="flex items-center gap-1.5 cursor-pointer border border-gray-200 rounded-lg px-3 py-1.5 hover:bg-gray-50">
                            <input type="checkbox" wire:model="empRoles" value="{{ $role->id }}"
                                   class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                            <span class="text-sm text-gray-700">{{ $role->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="button" wire:click="$set('showForm', false)" class="border border-gray-300 text-gray-700 font-semibold px-5 py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors" wire:loading.attr="disabled">
                    <span wire:loading.remove>إضافة الموظف</span>
                    <span wire:loading>جارٍ الحفظ...</span>
                </button>
            </div>
        </form>
    </div>
    @endif
</div>
