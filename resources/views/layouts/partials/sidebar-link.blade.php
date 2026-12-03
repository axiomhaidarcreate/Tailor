@props(['icon', 'label', 'route'])
<a href="{{ route($route) }}"
   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
          {{ request()->routeIs($route . '*') ? 'bg-primary-600 text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
    <span class="text-base">{{ $icon }}</span>
    <span>{{ $label }}</span>
</a>
