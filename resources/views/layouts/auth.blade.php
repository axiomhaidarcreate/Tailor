<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'TailorCloud') }} — {{ __('app.tagline') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gradient-to-br from-primary-50 to-primary-100 font-cairo">

    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md">

            {{-- Logo --}}
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-primary-600 rounded-2xl mb-4 shadow-lg">
                    <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-black text-primary-800">TailorCloud</h1>
                <p class="text-primary-600 mt-1">{{ __('app.tagline') }}</p>
            </div>

            {{-- Card --}}
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                {{ $slot }}
            </div>

            {{-- Footer --}}
            <p class="text-center text-sm text-gray-500 mt-6">
                &copy; {{ date('Y') }} TailorCloud. جميع الحقوق محفوظة.
            </p>
        </div>
    </div>

    @livewireScripts
</body>
</html>
