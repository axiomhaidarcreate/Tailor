<nav class="bg-white border-b border-gray-100 shadow-sm" x-data="{ open: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">

            <!-- Left: Mobile menu button + Title -->
            <div class="flex items-center">
                <button @click="$dispatch('toggle-sidebar')" class="p-2 rounded-md text-gray-500 hover:text-gray-700 focus:outline-none md:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <span class="text-lg font-semibold text-gray-800 {{ app()->getLocale() === 'ar' ? 'mr-4' : 'ml-4' }} md:hidden">
                    ✂ TailorCloud
                </span>
            </div>

            <!-- Right: Notifications + Language + User -->
            <div class="flex items-center gap-3">

                <!-- Notifications bell -->
                <button class="relative p-2 rounded-full text-gray-500 hover:bg-gray-100">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </button>

                <!-- Language -->
                <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1 text-xs font-medium text-gray-600 border border-gray-200 rounded-full hover:bg-gray-50">
                        {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                    </button>
                </form>

                <!-- User menu -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-gray-900">
                        <div class="h-8 w-8 rounded-full bg-primary-600 text-white flex items-center justify-center font-semibold text-xs">
                            {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
                        </div>
                        <span class="hidden sm:block max-w-24 truncate">{{ auth()->user()->name ?? '' }}</span>
                    </button>
                    <div x-show="open" @click.outside="open = false" x-transition
                         class="absolute {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-100 z-50 py-1">
                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                            {{ __('nav.profile') }}
                        </a>
                        <form method="POST" action="/logout">
                            @csrf
                            <button class="w-full text-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }} px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                {{ __('nav.logout') }}
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</nav>
