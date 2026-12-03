<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">{{ __('nav.roles') }}</h2>
        <button wire:click="openCreate"
                class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors">
            + دور جديد
        </button>
    </div>

    {{-- Roles List --}}
    @if(!$showForm)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($roles as $role)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-bold text-gray-800">{{ $role->name }}</h3>
                    @if($role->description)<p class="text-sm text-gray-500 mt-0.5">{{ $role->description }}</p>@endif
                    <p class="text-xs text-gray-400 mt-2">{{ $role->model_roles_count }} عضو</p>
                </div>
                <div class="flex gap-2">
                    @if(!$role->is_system)
                    <button wire:click="editRole({{ $role->id }})" class="text-xs text-primary-600 hover:underline">تعديل</button>
                    <button wire:click="deleteRole({{ $role->id }})" wire:confirm="هل تريد حذف هذا الدور؟" class="text-xs text-red-500 hover:underline">حذف</button>
                    @else
                    <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded">نظام</span>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Form --}}
    @if($showForm)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-bold text-gray-700 mb-5">{{ $editingRoleId ? 'تعديل الدور' : 'دور جديد' }}</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">اسم الدور <span class="text-red-500">*</span></label>
                <input wire:model="roleName" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="مثال: محاسب فرع">
                @error('roleName')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الوصف</label>
                <input wire:model="roleDescription" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500" placeholder="وصف مختصر...">
            </div>
        </div>

        <h4 class="font-semibold text-gray-700 mb-3">الصلاحيات</h4>
        <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
            @foreach($permissions as $module => $perms)
            <div>
                <h5 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $module }}</h5>
                <div class="flex flex-wrap gap-2">
                    @foreach($perms as $perm)
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model="selectedPermissions" value="{{ $perm->id }}"
                               class="h-4 w-4 text-primary-600 border-gray-300 rounded">
                        <span class="text-sm text-gray-700">{{ $perm->action }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div class="flex gap-3 mt-6">
            <button wire:click="$set('showForm', false)" class="border border-gray-300 text-gray-700 font-semibold px-5 py-2.5 rounded-lg hover:bg-gray-50">إلغاء</button>
            <button wire:click="saveRole" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors" wire:loading.attr="disabled">
                <span wire:loading.remove>حفظ الدور</span>
                <span wire:loading>جارٍ الحفظ...</span>
            </button>
        </div>
    </div>
    @endif
</div>
