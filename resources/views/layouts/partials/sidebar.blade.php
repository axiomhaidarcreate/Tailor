<aside class="fixed inset-y-0 {{ app()->getLocale() === 'ar' ? 'right-0 translate-x-full' : 'left-0 -translate-x-full' }} md:translate-x-0 z-50 w-64 bg-gray-900 text-white flex flex-col transform transition-transform duration-200 ease-in-out"
       x-data="{ open: false }"
       @toggle-sidebar.window="open = !open"
       @keydown.escape.window="open = false"
       :class="open ? '!translate-x-0' : ''">

    <!-- Logo -->
    <div class="flex items-center justify-center h-16 px-6 border-b border-gray-700 shrink-0">
        <span class="text-xl font-bold text-white tracking-tight">✂ TailorCloud</span>
    </div>

    <!-- Nav -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
        @php
            $currentUser = auth()->user();
            $isSuperAdmin = $currentUser?->isSuperAdmin() ?? false;
            $activeOrgId = session('active_organization_id') ?? ($isSuperAdmin ? \App\Models\Organization::withoutGlobalScopes()->orderBy('id')->value('id') : 0);
            $perms = $currentUser?->getPermissionsInOrganization((int) $activeOrgId) ?? [];
        @endphp

        @if($isSuperAdmin)
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">
                {{ __('nav.super_admin') }}
            </p>
            @include('layouts.partials.sidebar-link', ['icon' => '👑', 'label' => 'لوحة المنصة', 'route' => 'admin.dashboard'])
            @include('layouts.partials.sidebar-link', ['icon' => '🏢', 'label' => __('nav.organizations'), 'route' => 'admin.organizations'])
            @include('layouts.partials.sidebar-link', ['icon' => '💳', 'label' => __('nav.subscriptions'), 'route' => 'admin.subscriptions'])
            @include('layouts.partials.sidebar-link', ['icon' => '📋', 'label' => __('nav.plans'), 'route' => 'admin.plans'])
            <div class="pt-3 mt-3 border-t border-gray-700"></div>
        @endif

        @if($activeOrgId)
            @include('layouts.partials.sidebar-link', ['icon' => '🏠', 'label' => __('nav.dashboard'), 'route' => 'dashboard'])

            @if(in_array('orders.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '📋', 'label' => __('nav.orders'), 'route' => 'orders.index'])
            @endif

            @if(in_array('customers.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '👥', 'label' => __('nav.customers'), 'route' => 'customers.index'])
            @endif

            @if(in_array('measurements.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '📏', 'label' => __('nav.measurements'), 'route' => 'measurements.index'])
            @endif

            @if(in_array('production.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '🧵', 'label' => __('nav.production'), 'route' => 'production.index'])
            @endif

            @if(in_array('finance.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '💰', 'label' => __('nav.finance'), 'route' => 'finance.index'])
            @endif

            @if(in_array('inventory.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '📦', 'label' => __('nav.inventory'), 'route' => 'inventory.index'])
            @endif

            @if(in_array('reports.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '📊', 'label' => __('nav.reports'), 'route' => 'reports.index'])
            @endif

            @if(in_array('roles.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '🔐', 'label' => __('nav.roles'), 'route' => 'roles.index'])
            @endif

            @if(in_array('employees.view', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '👤', 'label' => __('nav.employees'), 'route' => 'employees.index'])
            @endif

            @if(in_array('settings.manage', $perms) || in_array('organizations.update', $perms) || $isSuperAdmin)
                @include('layouts.partials.sidebar-link', ['icon' => '💳', 'label' => __('nav.subscriptions'), 'route' => 'subscription.index'])
                @include('layouts.partials.sidebar-link', ['icon' => '⚙️', 'label' => __('nav.settings'), 'route' => 'settings.index'])
            @endif
        @endif

    </nav>

    <!-- Bottom: Org switcher -->
    <div class="p-3 border-t border-gray-700 text-xs text-gray-300 shrink-0">
        @if($isSuperAdmin)
            @php $allOrgs = \App\Models\Organization::withoutGlobalScopes()->orderBy('name')->get(['id', 'name']); @endphp
            @if($allOrgs->isNotEmpty())
                <form method="POST" action="{{ route('admin.switch-organization') }}">
                    @csrf
                    <label class="block text-[11px] text-gray-400 mb-1">الشركة النشطة الآن:</label>
                    <select name="organization_id" onchange="this.form.submit()"
                            class="w-full bg-gray-800 border border-gray-700 text-white text-xs rounded-lg px-2 py-1.5 focus:ring-1 focus:ring-primary-500">
                        @foreach($allOrgs as $o)
                            <option value="{{ $o->id }}" @selected((int)$activeOrgId === $o->id)>{{ $o->name }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <span class="text-gray-400">{{ __('nav.no_org') }}</span>
            @endif
        @else
            <div class="truncate">
                {{ $currentUser?->organizations()->first()?->name ?? __('nav.no_org') }}
            </div>
        @endif
    </div>

</aside>
