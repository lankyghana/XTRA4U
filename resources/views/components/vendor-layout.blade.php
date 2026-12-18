@props([
    'title' => 'Vendor Portal',
    'subtitle' => null,
    'active' => null,
    'vendor' => null,
])

{{--
    Vendor dashboard shell, shared by every page under /vendor/*.
    Visual redesign only: $navLinks, vendor_nav_paths(), $storefrontUrl,
    notificationBell(), and every route()/Alpine binding are unchanged —
    only the surrounding markup/classes were rewritten to the violet brand
    accent (--color-brand-violet in resources/css/app.css) that now runs
    through the whole product, not just the public storefront.
--}}
@once
    @php
        if (! function_exists('vendor_nav_paths')) {
            function vendor_nav_paths(string $name): string
            {
                return match ($name) {
                    'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6h-8V5z" />',
                    'orders' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 7h6m-6 4h6" />',
                    'fulfillment' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V9" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3h6l3 3" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13l2 2 4-4" />',
                    'products' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />',
                    'wallet' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V4m0 12v4m8-10a8 8 0 11-16 0 8 8 0 0116 0z" />',
                    'analytics' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2z" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9a2 2 0 012-2h2a2 2 0 012 2v10m0 0a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2" />',
                    'affiliates' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />',
                    'marketplace' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />',
                    'result-checkers' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10m-10 4h6m-8 6h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
                    'utility-bills' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />',
                    'reseller' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />',
                    'afa' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
                    'settings' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
                    'ussd' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />',
                    'support' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8M8 14h5m-9 6l3-3h11a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v14z" />',
                    'tutorials' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />'
                        . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    'developer-access' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />',
                    default => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />',
                };
            }
        }
    @endphp
@endonce

@php
    // Unread support conversations for THIS vendor. A failure here must never break the page.
    try {
        $supportPrincipal = \App\Support\Support\SupportPrincipal::tryVendor();
        $supportUnread = $supportPrincipal ? app(\App\Services\Support\SupportInbox::class)->unreadConversations($supportPrincipal) : 0;
    } catch (\Throwable $e) {
        $supportUnread = 0;
    }

    $storefrontUrl = $vendor && $vendor->vendor_code ? route('storefront.vendor', ['vendor' => $vendor->vendor_code]) : null;

    $navLinks = [
        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'href' => route('vendor.dashboard'),
            'matches' => ['vendor.dashboard'],
        ],
        [
            'key' => 'tutorials',
            'label' => 'How to use App',
            'href' => route('vendor.tutorials.index'),
            'matches' => ['vendor.tutorials.*'],
        ],
        [
            'key' => 'orders',
            'label' => 'Orders',
            'href' => route('vendor.orders.index'),
            'matches' => ['vendor.orders.*'],
        ],
        [
            'key' => 'fulfillment',
            'label' => 'Order Fulfillment',
            'href' => route('vendor.fulfillment.index'),
            'matches' => ['vendor.fulfillment.*'],
        ],
        [
            'key' => 'products',
            'label' => 'Products',
            'href' => route('vendor.products.index'),
            'matches' => ['vendor.products.*'],
        ],
        [
            'key' => 'wallet',
            'label' => 'Wallet',
            'href' => route('vendor.withdrawals.index'),
            'matches' => ['vendor.withdrawals.*'],
        ],
        [
            'key' => 'analytics',
            'label' => 'Analytics',
            'href' => route('vendor.analytics.index'),
            'matches' => ['vendor.analytics.*'],
        ],
        [
            'key' => 'affiliates',
            'label' => 'Affiliates',
            'href' => route('vendor.affiliates.index'),
            'matches' => ['vendor.affiliates.*'],
        ],
        [
            'key' => 'marketplace',
            'label' => 'Marketplace',
            'href' => route('vendor.marketplace.index'),
            'matches' => ['vendor.marketplace.*'],
        ],
        [
            'key' => 'result-checkers',
            'label' => 'Result Checkers',
            'href' => route('vendor.result-checkers.index'),
            'matches' => ['vendor.result-checkers.*'],
        ],
        [
            'key' => 'utility-bills',
            'label' => 'Utility Bill Sales',
            'href' => route('vendor.utility-bills.index'),
            'matches' => ['vendor.utility-bills.*'],
        ],
        [
            'key' => 'reseller',
            'label' => 'My Reseller Products',
            'href' => route('vendor.reseller.index'),
            'matches' => ['vendor.reseller.*'],
        ],
        [
            'key' => 'afa',
            'label' => 'AFA Registration',
            'href' => route('vendor.afa.index'),
            'matches' => ['vendor.afa.*'],
        ],
        [
            'key' => 'ussd',
            'label' => 'USSD Subscription',
            'href' => route('vendor.ussd.subscription.index'),
            'matches' => ['vendor.ussd.subscription.*'],
        ],
        [
            'key' => 'support',
            'label' => 'Support',
            'href' => route('vendor.support.index'),
            'matches' => ['vendor.support.*'],
            'badge' => $supportUnread,
        ],
        [
            'key' => 'developer-access',
            'label' => 'Developer API',
            'href' => route('developers.dashboard'),
            'matches' => ['developers.*'],
        ],
        [
            'key' => 'settings',
            'label' => 'Settings',
            'href' => route('vendor.settings.index'),
            'matches' => ['vendor.settings.*'],
        ],
    ];

    // Vendor Assistant link: only while the assistant is actually available (engine on, vendor surface on, tools ready).
    // A failure here must never break the page.
    try {
        if (app(\App\Services\Ai\VendorAssistant\VendorAssistant::class)->isAvailable()) {
            $navLinks[] = [
                'key' => 'assistant',
                'label' => 'Assistant',
                'href' => route('vendor.assistant.show'),
                'matches' => ['vendor.assistant.*'],
            ];
        }
    } catch (\Throwable $e) {
        // not shown
    }

    foreach ($navLinks as &$link) {
        $link['isActive'] = (($active ?? null) === $link['key'])
            || (!empty($link['matches']) && request()->routeIs(...$link['matches']));
    }
    unset($link);

    // Visual grouping only — every key below already exists in $navLinks above.
    // No link is added, removed, or reordered across group boundaries; this just
    // labels the existing list so a long sidebar scans faster.
    $navGroups = [
        'Overview' => ['dashboard', 'tutorials', 'assistant'],
        'Sell' => ['orders', 'fulfillment', 'products', 'utility-bills'],
        'Grow' => ['marketplace', 'reseller', 'affiliates', 'result-checkers', 'afa', 'ussd', 'developer-access'],
        'Finance' => ['wallet', 'analytics'],
        'Account' => ['support', 'settings'],
    ];

    // Safety net: a link that is defined above but missing from every group would silently never render (this is how
    // the Developer API entry once disappeared). Anything not grouped is shown under "More" instead.
    $ungroupedKeys = collect($navLinks)->pluck('key')->diff(collect($navGroups)->flatten())->values()->all();
    if ($ungroupedKeys !== []) {
        $navGroups['More'] = $ungroupedKeys;
    }

    $linkBaseClasses = 'group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors';
@endphp

<div x-data="{ openSidebar: false }" @keydown.window.escape="openSidebar = false" {{ $attributes->merge(['class' => 'flex min-h-screen bg-gray-50']) }}>
    <!-- Mobile sidebar -->
    <div x-cloak x-show="openSidebar" class="fixed inset-0 z-40 flex md:hidden" role="dialog" aria-modal="true">
        <div x-show="openSidebar" x-transition.opacity class="fixed inset-0 bg-black/30" @click="openSidebar = false"></div>
        <div x-show="openSidebar"
             x-transition:enter="transform transition ease-out duration-300"
             x-transition:enter-start="-translate-x-full opacity-0"
             x-transition:enter-end="translate-x-0 opacity-100"
             x-transition:leave="transform transition ease-in duration-200"
             x-transition:leave-start="translate-x-0 opacity-100"
             x-transition:leave-end="-translate-x-full opacity-0"
             class="relative flex w-4/5 max-w-sm flex-col text-white shadow-2xl rounded-r-2xl bg-brand-dark">
            <div class="flex items-center justify-between px-4 pt-5 pb-4 border-b border-white/10">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-brand-violet">
                        <span class="text-white font-bold text-sm">X4U</span>
                    </div>
                    <span class="ml-2 text-lg font-bold">Vendor Portal</span>
                </div>
                <button type="button" class="rounded-md p-2 text-white/80 hover:text-white focus:outline-none focus:ring-2 focus:ring-white" @click="openSidebar = false" aria-label="Close sidebar">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-3 py-6 space-y-4">
                @foreach ($navGroups as $groupLabel => $groupKeys)
                    @php $groupLinks = collect($navLinks)->whereIn('key', $groupKeys); @endphp
                    @if ($groupLinks->isNotEmpty())
                        <div>
                            <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/35">{{ $groupLabel }}</p>
                            <div class="space-y-1">
                                @foreach ($groupLinks as $link)
                                    @php
                                        $linkClasses = $link['isActive']
                                            ? 'text-white bg-brand-violet'
                                            : 'text-white/60 hover:text-white hover:bg-white/5';
                                        $iconClasses = $link['isActive'] ? 'text-white' : 'text-white/40 group-hover:text-white/70';
                                    @endphp
                                    <a
                                        href="{{ $link['href'] }}"
                                        class="{{ $linkBaseClasses }} {{ $linkClasses }}"
                                        @click="openSidebar = false"
                                        @if ($link['isActive']) aria-current="page" @endif
                                    >
                                        <svg class="mr-3 h-5 w-5 flex-shrink-0 {{ $iconClasses }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            {!! vendor_nav_paths($link['key']) !!}
                                        </svg>
                                        {{ $link['label'] }}
                                        @if (!empty($link['badge']))<span class="ml-auto inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-[11px] font-semibold text-white bg-red-500" aria-label="{{ $link['badge'] }} unread">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="border-t border-white/10 px-4 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center bg-brand-violet">
                            <span class="text-white font-medium text-sm">{{ strtoupper(substr(Auth::guard('vendor')->user()->name ?? 'VD', 0, 2)) }}</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium">{{ Auth::guard('vendor')->user()->name ?? 'Vendor User' }}</p>
                            <p class="text-xs text-white/50">{{ Auth::guard('vendor')->user()->email ?? 'vendor@example.com' }}</p>
                        </div>
                    </div>
                </div>
                <!-- Mobile Logout Button -->
                <form method="POST" action="{{ route('vendor.logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-white/10 hover:bg-white/15 rounded-lg transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Desktop sidebar -->
    {{--
        Layout fix only: three direct flex children so the brand header and the
        vendor/profile footer stay pinned, and only the <nav> scrolls when there
        isn't enough viewport height for every group. Previously the header, nav,
        and footer were all nested inside one `overflow-y-auto` column, so the
        header could scroll out of view on short screens. Links, groups, active
        states, colors, and icons below are unchanged.
    --}}
    <div class="hidden md:flex md:w-64 md:flex-col text-white bg-brand-dark" aria-label="Vendor navigation">
        <div class="flex items-center shrink-0 px-4 pt-5 pb-4">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-brand-violet">
                <span class="text-white font-bold text-sm">X4U</span>
            </div>
            <span class="ml-2 text-lg font-bold">Vendor Portal</span>
        </div>

        <nav class="flex-1 min-h-0 overflow-y-auto px-3 pb-4 space-y-4">
            @foreach ($navGroups as $groupLabel => $groupKeys)
                @php $groupLinks = collect($navLinks)->whereIn('key', $groupKeys); @endphp
                @if ($groupLinks->isNotEmpty())
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/35">{{ $groupLabel }}</p>
                        <div class="space-y-1">
                            @foreach ($groupLinks as $link)
                                @php
                                    $linkClasses = $link['isActive']
                                        ? 'text-white bg-brand-violet'
                                        : 'text-white/60 hover:text-white hover:bg-white/5';
                                    $iconClasses = $link['isActive'] ? 'text-white' : 'text-white/40 group-hover:text-white/70';
                                @endphp
                                <a
                                    href="{{ $link['href'] }}"
                                    class="{{ $linkBaseClasses }} {{ $linkClasses }}"
                                    @if ($link['isActive']) aria-current="page" @endif
                                >
                                    <svg class="mr-3 h-5 w-5 flex-shrink-0 {{ $iconClasses }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        {!! vendor_nav_paths($link['key']) !!}
                                    </svg>
                                    {{ $link['label'] }}
                                    @if (!empty($link['badge']))<span class="ml-auto inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-[11px] font-semibold text-white bg-red-500" aria-label="{{ $link['badge'] }} unread">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4 shrink-0">
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full flex items-center justify-center bg-brand-violet">
                    <span class="text-white font-medium text-sm">{{ strtoupper(substr(Auth::guard('vendor')->user()->name ?? 'VD', 0, 2)) }}</span>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-white">{{ Auth::guard('vendor')->user()->name ?? 'Vendor User' }}</p>
                    <p class="text-xs text-white/50">{{ Auth::guard('vendor')->user()->email ?? 'vendor@example.com' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <div class="flex flex-col flex-1 overflow-hidden">
        <header class="vui bg-white shadow-sm border-b border-gray-200">
            <div class="flex flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-3">
                    <button class="md:hidden p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-brand-violet" @click="openSidebar = true" aria-label="Open sidebar">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="text-sm text-gray-500">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                            {{--
                                Below sm: (640px) the bell sits on its own row (flex-col above) so
                                it never competes with the 4-button action grid for row width —
                                it's not one of the grid's cells and doesn't affect their sizing.
                                From sm: up this container is a wrapping flex row again, same as
                                before, so the bell rejoins the buttons on one line exactly like
                                the original desktop layout.
                            --}}
                            <!-- Notification Bell -->
                            <div x-data="notificationBell()" class="relative self-start sm:self-auto shrink-0">
                                <button @click="toggleDropdown()"
                                        class="relative p-2 rounded-full text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-brand-violet transition-colors"
                                        aria-label="View notifications">
                                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    <!-- Notification Badge -->
                                    <span x-show="unreadCount > 0"
                                          x-text="unreadCount > 99 ? '99+' : unreadCount"
                                          x-cloak
                                          class="absolute -top-1 -right-1 inline-flex items-center justify-center px-1 py-0.5 text-[10px] sm:text-xs font-bold leading-none text-white bg-red-500 rounded-full min-w-[16px] sm:min-w-[18px]">
                                    </span>
                                </button>

                                <!-- Notification Dropdown -->
                                <div x-show="isOpen"
                                     x-cloak
                                     @click.outside="isOpen = false"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="fixed sm:absolute inset-x-2 sm:inset-x-auto sm:right-0 top-16 sm:top-auto sm:mt-2 w-auto sm:w-80 bg-white rounded-xl shadow-lg ring-1 ring-black ring-opacity-5 z-50 overflow-hidden max-h-[80vh] sm:max-h-none">
                                    <!-- Header -->
                                    <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between sticky top-0">
                                        <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
                                        <button x-show="unreadCount > 0"
                                                @click="markAllRead()"
                                                class="text-xs font-medium text-brand-violet">
                                            Mark all as read
                                        </button>
                                    </div>

                                    <!-- Notifications List -->
                                    <div class="max-h-[60vh] sm:max-h-96 overflow-y-auto">
                                        <template x-if="loading">
                                            <div class="px-4 py-8 text-center text-gray-500">
                                                <svg class="animate-spin h-6 w-6 mx-auto text-brand-violet" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <p class="mt-2 text-sm">Loading notifications...</p>
                                            </div>
                                        </template>

                                        <template x-if="!loading && notifications.length === 0">
                                            <div class="px-4 py-8 text-center text-gray-500">
                                                <svg class="h-10 w-10 sm:h-12 sm:w-12 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                                </svg>
                                                <p class="mt-2 text-sm">No notifications yet</p>
                                            </div>
                                        </template>

                                        <template x-for="notification in notifications" :key="notification.id">
                                            <div @click="openNotification(notification)"
                                                 :class="{ 'bg-violet-50': !notification.read_at }"
                                                 class="px-3 sm:px-4 py-3 border-b border-gray-100 hover:bg-gray-50 cursor-pointer transition-colors active:bg-gray-100">
                                                <div class="flex items-start gap-2 sm:gap-3">
                                                    <div :class="getIconBgClass(notification.type)" class="flex-shrink-0 w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center">
                                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path x-show="notification.type === 'new_order' || notification.type === 'affiliate_order'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                                            <path x-show="notification.type === 'order_completed'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            <path x-show="notification.type === 'withdrawal_approved'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V4m0 12v4" />
                                                            <path x-show="!['new_order', 'affiliate_order', 'order_completed', 'withdrawal_approved'].includes(notification.type)" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <p class="text-sm font-medium text-gray-900 leading-tight" x-text="notification.title"></p>
                                                        <p class="text-xs text-gray-500 mt-0.5 line-clamp-2 leading-relaxed" x-text="notification.message"></p>
                                                        <p class="text-[11px] sm:text-xs text-gray-400 mt-1" x-text="formatTime(notification.created_at)"></p>
                                                    </div>
                                                    <span x-show="!notification.read_at" class="flex-shrink-0 w-2 h-2 rounded-full mt-1 bg-brand-violet"></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{--
                                The four actions (page-supplied actions slot, View Storefront, Log
                                Out) render as a balanced 2-column grid below sm: (640px) — every
                                item is w-full so its cell width comes from the grid, never from its
                                own label length — and fall back to the original horizontal
                                flex-wrap row from sm: up. Same markup/slot at every breakpoint, no
                                separate mobile logic.
                            --}}
                            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                                @isset($actions)
                                    {{ $actions }}
                                @endisset

                                @if ($storefrontUrl)
                                    {{--
                                        Visible on true mobile (<768px, part of the balanced grid
                                        above) and on full desktop (lg:, 1024px+). Hidden only in the
                                        768-1023px tablet band, where the persistent 256px sidebar
                                        (from md:) plus the page's own header actions (e.g. Dashboard's
                                        Share Store Link + Quick Buy) can outgrow the remaining row
                                        width and get clipped by the content column's overflow-hidden
                                        rather than wrapping cleanly.

                                        `md:hidden` / `lg:inline-flex` (not a bare `hidden`) is
                                        deliberate: <x-button>'s own base classes always include an
                                        unprefixed `inline-flex`, and a bare `hidden` has the same
                                        specificity — whichever happens to land later in Tailwind's
                                        generated stylesheet wins, unconditionally, at every width.
                                        Prefixed variants each carry their own media query, so
                                        `lg:inline-flex` reliably overrides `md:hidden` from 1024px up.
                                    --}}
                                    <x-button href="{{ $storefrontUrl }}" variant="outline" size="sm" class="w-full sm:w-auto justify-center md:hidden lg:inline-flex whitespace-nowrap shrink-0">
                                        View Storefront
                                    </x-button>
                                @endif

                                {{--
                                    Always show the "Log Out" label, on every breakpoint — the grid
                                    (mobile) / flex-wrap (sm:+) above already gives it its own cell
                                    or its own line, so there's no need to compress the label away to
                                    an unlabeled icon.
                                --}}
                                <form method="POST" action="{{ route('vendor.logout') }}" class="m-0 w-full sm:w-auto sm:inline-flex shrink-0">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm" class="w-full sm:w-auto justify-center whitespace-nowrap text-xs sm:text-sm px-2.5 sm:px-3 shrink-0">
                                        <svg class="h-4 w-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        Log Out
                                    </x-button>
                                </form>
                            </div>
                        </div>
            </div>
        </header>

        <main class="vui flex-1 overflow-y-auto bg-gray-50">
            <div class="py-6 px-4 sm:px-6 lg:px-8">
                {{-- Informational notices from Content > Announcements (vendor audience). --}}
                <x-cms.announcement-bar audience="vendor" />
                {{ $slot }}
            </div>
        </main>

        {{-- Floating support launcher (hidden on the support pages themselves). --}}
        @unless (request()->routeIs('vendor.support.*'))
            <a href="{{ route('vendor.support.index') }}"
               class="fixed bottom-5 right-5 z-30 inline-flex items-center gap-2 rounded-full bg-gray-900 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-white shadow-lg ring-1 ring-white/10 transition hover:bg-gray-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-violet"
               aria-label="Support{{ $supportUnread ? ', '.$supportUnread.' unread' : '' }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.5 9.5a2.5 2.5 0 114.2 1.8c-.8.7-1.7 1.2-1.7 2.2M12 17h.01" />
                </svg>
                Support
                @if ($supportUnread)
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-[11px] font-semibold">{{ $supportUnread > 99 ? '99+' : $supportUnread }}</span>
                @endif
            </a>
        @endunless
    </div>
</div>

<script>
    function notificationBell() {
        return {
            isOpen: false,
            loading: false,
            notifications: [],
            unreadCount: 0,

            init() {
                this.fetchNotifications();
                // Refresh notifications every 30 seconds
                setInterval(() => {
                    if (!this.isOpen) {
                        this.fetchNotifications();
                    }
                }, 30000);
            },

            async toggleDropdown() {
                this.isOpen = !this.isOpen;
                if (this.isOpen) {
                    await this.fetchNotifications();
                }
            },

            async fetchNotifications() {
                this.loading = true;
                try {
                    const response = await fetch('{{ route("vendor.notifications.index") }}');
                    const data = await response.json();
                    this.notifications = data.notifications;
                    this.unreadCount = data.unreadCount;
                } catch (error) {
                    console.error('Failed to fetch notifications:', error);
                } finally {
                    this.loading = false;
                }
            },

            urlFor(n) {
                const d = n.data || {};
                switch (n.type) {
                    case 'support_reply':
                        return d.conversation_id ? '{{ url('/vendor/support') }}/' + d.conversation_id : '{{ route('vendor.support.index') }}';
                    case 'new_order':
                    case 'order_completed':
                    case 'order_refunded':
                        return '{{ route('vendor.orders.index') }}';
                    case 'affiliate_order':
                        return '{{ url('/vendor/orders/affiliate') }}';
                    case 'withdrawal_approved':
                    case 'withdrawal_rejected':
                        return '{{ route('vendor.withdrawals.index') }}';
                    case 'afa_registration':
                        return '{{ route('vendor.afa.index') }}';
                    default:
                        return null;
                }
            },

            async openNotification(n) {
                const url = this.urlFor(n);
                await this.markAsRead(n.id);
                if (url) window.location.href = url;
            },

            async markAsRead(id) {
                try {
                    await fetch(`/vendor/notifications/${id}/read`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    const notification = this.notifications.find(n => n.id === id);
                    if (notification && !notification.read_at) {
                        notification.read_at = new Date().toISOString();
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }
                } catch (error) {
                    console.error('Failed to mark notification as read:', error);
                }
            },

            async markAllRead() {
                try {
                    await fetch('{{ route("vendor.notifications.read-all") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    this.notifications.forEach(n => {
                        if (!n.read_at) {
                            n.read_at = new Date().toISOString();
                        }
                    });
                    this.unreadCount = 0;
                } catch (error) {
                    console.error('Failed to mark all notifications as read:', error);
                }
            },

            getIconBgClass(type) {
                const classes = {
                    'new_order': 'bg-green-500',
                    'affiliate_order': 'bg-purple-500',
                    'order_completed': 'bg-blue-500',
                    'withdrawal_approved': 'bg-yellow-500',
                    'withdrawal_rejected': 'bg-red-500'
                };
                return classes[type] || 'bg-gray-500';
            },

            formatTime(timestamp) {
                const date = new Date(timestamp);
                const now = new Date();
                const diff = Math.floor((now - date) / 1000);

                if (diff < 60) return 'Just now';
                if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
                if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
                if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';

                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }
        }
    }
</script>
