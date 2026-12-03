<div class="p-8 sm:p-10">
    <div class="mb-7">
        <h2 class="text-2xl font-extrabold text-gray-900">تسجيل الدخول</h2>
        <p class="text-gray-500 text-sm mt-1">أدخل بياناتك للوصول إلى لوحة إدارة الخياطة</p>
    </div>

    <form wire:submit="login" class="space-y-5">
        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">البريد الإلكتروني</label>
            <input
                id="email"
                wire:model="email"
                type="email"
                autocomplete="email"
                dir="ltr"
                class="w-full px-4 py-3 text-right bg-gray-50 border border-gray-300 rounded-xl text-gray-900 placeholder-gray-400 focus:bg-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition @error('email') border-red-500 bg-red-50 @enderror"
                placeholder="admin@tailorcloud.app"
            >
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">كلمة المرور</label>
            <input
                id="password"
                wire:model="password"
                type="password"
                autocomplete="current-password"
                dir="ltr"
                class="w-full px-4 py-3 text-right bg-gray-50 border border-gray-300 rounded-xl text-gray-900 placeholder-gray-400 focus:bg-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition @error('password') border-red-500 bg-red-50 @enderror"
                placeholder="••••••••"
            >
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Remember Me --}}
        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center cursor-pointer select-none">
                <input wire:model="remember" type="checkbox" id="remember" class="h-4 w-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                <span class="mr-2 text-sm text-gray-600">تذكرني</span>
            </label>
        </div>

        {{-- Submit --}}
        <button
            type="submit"
            class="w-full bg-primary-600 hover:bg-primary-700 active:bg-primary-800 text-white font-bold py-3 px-4 rounded-xl shadow-md shadow-primary-600/20 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer"
            wire:loading.attr="disabled"
        >
            <span wire:loading.remove>تسجيل الدخول</span>
            <span wire:loading class="flex items-center gap-2">
                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                جارٍ الدخول...
            </span>
        </button>
    </form>

    <div class="mt-7 pt-5 border-t border-gray-100 text-center text-sm text-gray-600">
        ليس لديك حساب؟
        <a href="{{ route('register') }}" wire:navigate class="text-primary-600 font-bold hover:text-primary-700 hover:underline mr-1">
            إنشاء حساب جديد
        </a>
    </div>
</div>
