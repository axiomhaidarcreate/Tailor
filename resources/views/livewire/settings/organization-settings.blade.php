<div>
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-5 text-sm">✓ {{ session('success') }}</div>
    @endif

    <h2 class="text-2xl font-bold text-gray-800 mb-6">{{ __('nav.settings') }}</h2>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
        <form wire:submit="saveSettings" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">اسم المؤسسة <span class="text-red-500">*</span></label>
                <input wire:model="orgName" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                @error('orgName')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">العملة الافتراضية</label>
                    <select wire:model="currency" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="YER">ريال يمني (YER)</option>
                        <option value="SAR">ريال سعودي (SAR)</option>
                        <option value="USD">دولار أمريكي (USD)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">رقم الهاتف</label>
                    <input wire:model="phone" type="tel" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">العنوان</label>
                <input wire:model="address" type="text" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">شعار المؤسسة</label>
                <input wire:model="logo" type="file" accept="image/*" class="text-sm text-gray-600">
                @error('logo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2.5 rounded-lg transition-colors" wire:loading.attr="disabled">
                <span wire:loading.remove>حفظ الإعدادات</span>
                <span wire:loading>جارٍ الحفظ...</span>
            </button>
        </form>
    </div>
</div>
