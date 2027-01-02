<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') Pizi</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;700;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f6f5f1; }
        h1, h2, h3, .font-display { font-family: 'Fraunces', serif; letter-spacing: -0.02em; }
        
        /* Mobile sidebar - ONLY apply transform on mobile */
        @media (max-width: 767px) {
            #sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                /* Let top:0 + bottom:0 size this to the REAL visible screen —
                   the h-screen (100vh) utility class conflicts with that on
                   phones/in-app browsers whose address bar isn't counted in
                   100vh, which was pushing the Logout button off-screen. */
                height: auto;
                z-index: 50;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            #sidebar.open {
                transform: translateX(0);
            }
        }
        
        #sidebar details > summary { list-style: none; }
        #sidebar details > summary::-webkit-details-marker { display: none; }
        #sidebar details[open] > summary .pz-chev { transform: rotate(180deg); }
        /* Desktop - always visible, no transform */
        @media (min-width: 768px) {
            #sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                align-self: flex-start;
                transform: none !important;
                display: flex;
            }
        }
    </style>
    @stack('head')
@include('partials.emoji-icons')
{{-- Tailwind, built into our own file (scripts/build-css.sh). Keep it last in the head. --}}
<link rel="stylesheet" href="{{ asset('css/pizi-panel.css') }}?v={{ @filemtime(public_path('css/pizi-panel.css')) }}">
</head>
<body class="text-ink-950">

<div class="min-h-screen flex">

    {{-- ===== MOBILE BACKDROP ===== --}}
    <div id="sidebarBackdrop" 
         onclick="closeSidebar()" 
         class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-40 md:hidden"></div>

    {{-- ===== SIDEBAR ===== --}}
    <aside id="sidebar"
           class="w-64 bg-ink-950 text-cream flex-shrink-0 flex flex-col h-screen overflow-hidden">
        
        {{-- Logo + Close button --}}
        <div class="px-5 py-3 flex items-center justify-between border-b border-cream/10 flex-shrink-0">
            <a href="/" class="flex items-center gap-2 bg-white rounded-xl px-3 py-1.5">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Pizi" class="h-8 w-auto">
            </a>
            <button onclick="closeSidebar()" aria-label="Close menu" class="md:hidden p-1 text-cream/70 hover:text-cream">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Find a menu item quickly --}}
        <div class="px-4 pt-3 flex-shrink-0">
            <label class="relative block">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-cream/50"></i>
                <input type="search" id="navSearch" placeholder="Search menu…" autocomplete="off" class="w-full pl-9 pr-3 py-2 rounded-lg bg-cream/10 text-sm text-cream placeholder-cream/40 border border-transparent focus:border-coral-500 focus:outline-none">
            </label>
            <p id="navEmpty" class="hidden px-3 pt-3 text-xs text-cream/50">Nothing found.</p>
        </div>
        <nav class="flex-1 px-4 pt-2 pb-4 space-y-0.5 text-sm overflow-y-auto">
            @php $role = auth()->user()->role; @endphp

            @if($role === 'admin')
                @php
                    $r = fn (...$names) => request()->routeIs(...$names);
                    $pendingReports = \App\Models\LeadReport::where('status', 'pending')->count();
                    // [label, icon, url, is it the open page, badge number]
                    $adminMenu = [
                        'Analytics' => [
                            ['Analytics', 'chart-line', route('admin.analytics.index'), $r('admin.analytics.*'), 0],
                            ['Chat Analytics', 'comment-dots', url('/admin/chat-analytics'), request()->path() === 'admin/chat-analytics', 0],
                            ['Lead insights', 'chart-column', route('admin.lead-insights.index'), $r('admin.lead-insights.*'), 0],
                            ['PG Overview', 'chart-pie', route('admin.pg.overview'), $r('admin.pg.*'), 0],
                        ],
                        'Leads' => [
                            ['All Leads', 'bullseye', route('admin.leads.index'), $r('admin.leads.*'), 0],
                            ['+ Add Lead', 'plus', route('leads.manual.create'), $r('leads.manual.*'), 0],
                            ['Lead reports', 'flag', route('admin.lead-reports.index'), $r('admin.lead-reports.*'), $pendingReports],
                            ['Telecallers', 'phone', route('admin.telecallers.index'), $r('admin.telecallers.*'), 0],
                            ['Ad Form Mapping', 'clipboard-list', route('admin.ad-lead-forms.index'), $r('admin.ad-lead-forms.*'), 0],
                        ],
                        'Properties' => [
                            ['Properties', 'house', route('admin.properties.index'), $r('admin.properties.*') && !$r('admin.properties.create'), 0],
                            ['+ Add Property', 'plus', route('admin.properties.create'), $r('admin.properties.create'), 0],
                            ['All Rooms', 'bed', route('admin.rooms.index'), $r('admin.rooms.*'), 0],
                            ['Reviews', 'star', route('admin.reviews.index'), $r('admin.reviews.*'), 0],
                        ],
                        'Tenants & rent' => [
                            ['All Tenants', 'users', route('admin.tenants.index'), $r('admin.tenants.*'), 0],
                            ['All Agreements', 'file-lines', route('admin.agreements.index'), $r('admin.agreements.*'), 0],
                            ['All Rent Bills', 'sack-dollar', route('admin.rent.index'), $r('admin.rent.*'), 0],
                            ['All Complaints', 'screwdriver-wrench', route('admin.complaints.index'), $r('admin.complaints.*'), 0],
                        ],
                        'Money & plans' => [
                            ['Bed Plan', 'bed', route('admin.bed-plans.index'), $r('admin.bed-plans.*'), 0],
                            ['Invoices', 'receipt', route('admin.invoices.index'), $r('admin.invoices.*'), 0],
                            ['Lead Wallets', 'sack-dollar', route('admin.wallets.index'), $r('admin.wallets.*'), 0],
                            ['Packages', 'credit-card', route('admin.packages.index'), $r('admin.packages.*'), 0],
                            ['Pricing', 'dollar-sign', route('admin.pricing.index'), $r('admin.pricing.*'), 0],
                        ],
                        'People' => [
                            ['Field Tracker', 'car', route('admin.field-tracker.index'), $r('admin.field-tracker.*'), 0],
                            ['Login Activity', 'clock-rotate-left', route('admin.users.activity'), $r('admin.users.activity'), 0],
                            ['Owner report', 'file-invoice', route('admin.owner-report'), $r('admin.owner-report'), 0],
                            ['Users', 'users', route('admin.users.index'), $r('admin.users.*') && !$r('admin.users.activity'), 0],
                        ],
                        'Website & app' => [
                            ['App Messages', 'mobile-screen', route('admin.app-updates'), $r('admin.app-updates*'), 0],
                            ['Blogs', 'pen-to-square', route('admin.blogs.index'), $r('admin.blogs.*'), 0],
                            ['Area pages', 'map-location-dot', route('seo.areas.index'), $r('seo.areas.*'), 0],
                        ],
                    ];
                @endphp
                <a href="{{ route('admin.dashboard') }}" data-nav="dashboard" class="pz-nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ $r('admin.dashboard') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Dashboard</a>
                @php
                    try { $wqBadge = (int) (\App\Services\AdminWorkQueue::summary()['leads_over_3_days'] ?? 0); } catch (\Throwable $e) { $wqBadge = 0; }
                @endphp
                <a href="{{ route('admin.work-queue') }}" data-nav="work queue leads verify owners call" class="pz-nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ $r('admin.work-queue*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-list-check fa-fw"></i> Work queue @if($wqBadge > 0)<span class="ml-auto text-xs bg-rose-500 text-white rounded-full px-2 py-0.5" title="Leads not called for over 3 days">{{ $wqBadge > 999 ? '999+' : $wqBadge }}</span>@endif</a>
                @foreach($adminMenu as $group => $items)
                    @php
                        $hasActive = collect($items)->contains(fn ($i) => $i[3]);
                        $groupBadge = collect($items)->sum(fn ($i) => $i[4]);
                    @endphp
                    <details class="pz-nav-group mt-1" data-open="{{ $hasActive ? 1 : 0 }}" @if($hasActive) open @endif>
                        <summary class="pz-nav-head flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/10 cursor-pointer select-none text-[13px] font-bold uppercase tracking-wide {{ $hasActive ? 'text-coral-500 bg-cream/5' : 'text-cream' }}">
                            <i class="fa-solid fa-{{ ['Analytics' => 'chart-pie', 'Leads' => 'bullseye', 'Properties' => 'house', 'Tenants & rent' => 'users', 'Money & plans' => 'wallet', 'People' => 'user-group', 'Website & app' => 'globe'][$group] ?? 'folder' }} fa-fw {{ $hasActive ? '' : 'text-cream/70' }}"></i>
                            <span class="flex-1">{{ $group }}</span>
                            @if($groupBadge > 0)<span class="text-[10px] bg-rose-500 text-white rounded-full px-1.5 py-0.5 normal-case tracking-normal">{{ $groupBadge }}</span>@endif
                            <i class="fa-solid fa-chevron-down text-[11px] pz-chev transition-transform"></i>
                        </summary>
                        <div class="ml-3 pl-2 border-l border-cream/10 space-y-0.5 pb-1">
                            @foreach($items as [$label, $icon, $href, $active, $badge])
                                <a href="{{ $href }}" data-nav="{{ strtolower($label) }} {{ strtolower($group) }}" class="pz-nav-link flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-cream/5 {{ $active ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-{{ $icon }} fa-fw"@if($icon === 'star') style="color:#f59e0b"@endif></i> {{ $label }} @if($badge > 0)<span class="ml-auto text-xs bg-rose-500 text-white rounded-full px-2 py-0.5">{{ $badge }}</span>@endif</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach

@elseif($role === 'owner' || $role === 'pg_manager')
                @php
                    $me = auth()->user();
                    $isOwner = $me->role === 'owner';
                    $r = fn (...$names) => request()->routeIs(...$names);
                    // Grouped by what the owner is doing; A to Z inside each group.
                    $menu = [
                        '' => [
                            ['Dashboard', 'chart-column', 'owner.dashboard', $r('owner.dashboard'), true],
                            ['Analytics', 'chart-line', 'owner.analytics', $r('owner.analytics'), $me->hasFeature('analytics')],
                        ],
                        'Properties' => [
                            ['Electricity', 'bolt', 'owner.electricity.index', $r('owner.electricity.*'), $isOwner],
                            ['List new property', 'circle-plus', 'owner.properties.create', $r('owner.properties.create'), $isOwner],
                            ['My Properties', 'house', 'owner.properties.index', $r('owner.properties.*') && !$r('owner.properties.create'), $me->hasFeature('properties')],
                            ['Rooms & Beds', 'bed', 'owner.rooms.index', $r('owner.rooms.*'), $me->hasFeature('rooms')],
                        ],
                        'Check-in & out' => [
                            ['New Booking', 'calendar-plus', 'owner.bookings.create', $r('owner.bookings.create'), $me->hasFeature('tenants')],
                            ['Manage Bookings', 'calendar-check', 'owner.bookings.index', $r('owner.bookings.*') && !$r('owner.bookings.create'), $me->hasFeature('tenants')],
                            ['Notice Period', 'door-open', 'owner.notice-period.index', $r('owner.notice-period.*'), $me->hasFeature('tenants')],
                            ['Checkouts', 'right-from-bracket', 'owner.checkouts.index', $r('owner.checkouts.*'), $me->hasFeature('tenants')],
                        ],
                        'Tenants & rent' => [
                            // the two used every day first, then A to Z
                            ['My Tenants', 'users', 'owner.tenants.index', $r('owner.tenants.*'), $me->hasFeature('tenants')],
                            ['Rent Collection', 'sack-dollar', 'owner.rent.index', $r('owner.rent.*') && !$r('owner.rent.archive'), $me->hasFeature('rent')],
                            ['Agreements', 'file-lines', 'owner.agreements.index', $r('owner.agreements.*'), $me->hasFeature('agreements')],
                            ['Bill Archive', 'box-archive', 'owner.rent.archive', $r('owner.rent.archive'), $isOwner],
                            ['Complaints', 'screwdriver-wrench', 'owner.complaints.index', $r('owner.complaints.*'), $me->hasFeature('complaints')],
                            ['Announcements', 'bullhorn', 'owner.notices.index', $r('owner.notices.*'), true],
                        ],
                        'Leads & credits' => [
                            ['Bed Wallet', 'bed', 'owner.bed-wallet', $r('owner.bed-wallet'), $isOwner],
                            ['Billing & GST Info', 'building', 'owner.billing.edit', $r('owner.billing.*'), $isOwner],
                            ['Buy Credits', 'credit-card', 'owner.packages', $r('owner.packages') || $r('owner.checkout'), $isOwner],
                            ['Lead Wallet', 'sack-dollar', 'owner.wallet', $r('owner.wallet'), $isOwner],
                            ['Leads', 'bullseye', 'owner.leads.index', $r('owner.leads.*'), $isOwner || $me->hasFeature('leads')],
                            ['My Credits', 'sack-dollar', 'owner.wallet', $r('owner.wallet'), !$isOwner && $me->hasFeature('leads')],
                            ['My Invoices', 'receipt', 'owner.invoices.index', $r('owner.invoices.*'), $isOwner],
                        ],
                        'Team & more' => [
                            ['PG Managers', 'user', 'owner.pg-managers.index', $r('owner.pg-managers.*'), $isOwner],
                            ['Reviews', 'star', 'owner.reviews.index', $r('owner.reviews.*'), $isOwner],
                        ],
                    ];
                @endphp
                @foreach($menu as $group => $items)
                    @php $items = array_values(array_filter($items, fn ($i) => $i[4])); @endphp
                    @continue(!$items)
                    @if($group === '')
                        @foreach($items as [$label, $icon, $routeName, $active])
                            <a href="{{ route($routeName) }}" data-nav="{{ strtolower($label) }}" class="pz-nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ $active ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-{{ $icon }} fa-fw"></i> {{ $label }}</a>
                        @endforeach
                    @else
                        @php $hasActive = collect($items)->contains(fn ($i) => $i[3]); @endphp
                        <details class="pz-nav-group mt-1" data-open="{{ $hasActive ? 1 : 0 }}" @if($hasActive) open @endif>
                            <summary class="pz-nav-head flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/10 cursor-pointer select-none text-[13px] font-bold uppercase tracking-wide {{ $hasActive ? 'text-coral-500 bg-cream/5' : 'text-cream' }}">
                                <i class="fa-solid fa-{{ ['Properties' => 'house', 'Check-in & out' => 'calendar-check', 'Tenants & rent' => 'users', 'Leads & credits' => 'bullseye', 'Team & more' => 'user-group'][$group] ?? 'folder' }} fa-fw {{ $hasActive ? '' : 'text-cream/70' }}"></i>
                                <span class="flex-1">{{ $group }}</span>
                                <i class="fa-solid fa-chevron-down text-[11px] pz-chev transition-transform"></i>
                            </summary>
                            <div class="ml-3 pl-2 border-l border-cream/10 space-y-0.5 pb-1">
                                @foreach($items as [$label, $icon, $routeName, $active])
                                    <a href="{{ route($routeName) }}" data-nav="{{ strtolower($label) }} {{ strtolower($group) }}" class="pz-nav-link flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-cream/5 {{ $active ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-{{ $icon }} fa-fw"@if($icon === 'star') style="color:#f59e0b"@endif></i> {{ $label }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @endforeach

            @elseif($role === 'telecaller')
                <a href="{{ route('telecaller.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('telecaller.dashboard') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Dashboard</a>
                <a href="{{ route('telecaller.leads.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('telecaller.leads.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-bullseye fa-fw"></i> My Leads</a>
                <a href="{{ route('telecaller.insights') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('telecaller.insights') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-pie fa-fw"></i> Lead insights</a>
                <a href="{{ route('leads.manual.create') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('leads.manual.*') ? 'bg-cream/10 text-coral-500' : '' }}">+ Add Lead</a>
                <a href="{{ route('telecaller.owner-prospects.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('telecaller.owner-prospects.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-house fa-fw"></i> Owner Prospects</a>

            @elseif($role === 'field_executive')
                <a href="{{ route('field.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('field.dashboard') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Dashboard</a>
                <a href="{{ route('field.visits.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('field.visits.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-calendar-days fa-fw"></i> My Visits</a>
                <a href="{{ route('field.visits.index', ['status' => 'scheduled']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5"><i class="fa-solid fa-hourglass-half fa-fw"></i> Pending</a>
                <a href="{{ route('field.visits.index', ['status' => 'completed']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5"><i class="fa-solid fa-circle-check fa-fw"></i> Completed</a>

            @elseif($role === 'seo_manager')
                <a href="{{ route('seo.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('seo.dashboard') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> SEO Dashboard</a>
                <a href="{{ route('seo.settings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('seo.settings.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-magnifying-glass fa-fw"></i> SEO Pages</a>
                <a href="{{ route('seo.areas.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('seo.areas.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-map-location-dot fa-fw"></i> Area pages</a>
                <a href="{{ route('seo.blogs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('seo.blogs.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-pen-to-square fa-fw"></i> Blogs</a>
            @endif
            
              <a href="{{ route('account.edit') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 mt-4 {{ request()->routeIs('account.*') ? 'bg-cream/10 text-coral-500' : '' }}">
                <i class="fa-solid fa-user fa-fw"></i> My Profile
            </a>

            <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 mt-4 {{ request()->routeIs('notifications.*') ? 'bg-cream/10 text-coral-500' : '' }}">
                <i class="fa-solid fa-bell fa-fw"></i> Notifications
                @php $unread = auth()->user()->unreadNotifications->count(); @endphp
                @if($unread > 0)
                    <span class="ml-auto px-2 py-0.5 rounded-full bg-coral-500 text-white text-xs font-bold">{{ $unread }}</span>
                @endif
            </a>

            <div class="pt-6 mt-6 border-t border-cream/10">
                <a href="/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 text-cream/70">← View site</a>
            </div>
        </nav>

        <div class="p-4 border-t border-cream/10 flex-shrink-0 flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <div class="text-[10px] uppercase tracking-wide text-cream/50">Signed in as</div>
                <div class="text-sm font-semibold truncate">{{ auth()->user()->name }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="px-3 py-2 text-sm font-semibold rounded-lg bg-cream/10 hover:bg-rose-500 hover:text-white transition" title="Logout"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Logout</button>
            </form>
        </div>
        <script>
        (function () {
            var box = document.getElementById('navSearch'); if (!box) return;
            var links = document.querySelectorAll('#sidebar .pz-nav-link'), groups = document.querySelectorAll('#sidebar .pz-nav-group');
            box.addEventListener('input', function () {
                var q = box.value.trim().toLowerCase(), any = false;
                links.forEach(function (a) { var show = !q || a.dataset.nav.indexOf(q) !== -1; a.style.display = show ? '' : 'none'; if (show) any = true; });
                groups.forEach(function (g) { var vis = Array.prototype.some.call(g.querySelectorAll('.pz-nav-link'), function (a) { return a.style.display !== 'none'; }); g.style.display = vis ? '' : 'none'; if (g.tagName === 'DETAILS') g.open = q ? vis : g.dataset.open === '1'; });
                document.getElementById('navEmpty').classList.toggle('hidden', any || !q);
            });
            box.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var first = Array.prototype.find.call(links, function (a) { return a.style.display !== 'none'; }); if (first) location.href = first.href; } });
        })();
        </script>
    </aside>

    {{-- ===== MAIN CONTENT ===== --}}
    <div class="flex-1 min-w-0">

        {{-- MOBILE TOP BAR --}}
        <header class="md:hidden bg-white border-b border-ink-900/10 px-4 py-3 flex items-center justify-between sticky top-0 z-30">
            <button onclick="openSidebar()" aria-label="Open menu" class="p-2 hover:bg-ink-900/5 rounded-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="flex items-center gap-2">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Pizi" class="h-7 w-auto">
            </div>
            <a href="{{ route('notifications.index') }}" class="relative p-2 hover:bg-ink-900/5 rounded-lg">
                <span class="text-xl"><i class="fa-solid fa-bell fa-fw"></i></span>
                @if($unread > 0)
                    <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-coral-500 text-white text-xs font-bold flex items-center justify-center">{{ $unread > 99 ? '99+' : $unread }}</span>
                @endif
            </a>
        </header>

        {{-- DESKTOP TOP HEADER --}}
        <header class="hidden md:flex bg-white border-b border-ink-900/10 px-6 py-3 items-center justify-end gap-4">
            @if(auth()->user()->role === 'admin')
                @include('admin.partials.top-strip')
            @endif
            <div id="notifBell" class="relative">
                <button onclick="toggleNotifPanel()" class="relative p-2 hover:bg-ink-900/5 rounded-lg">
                    <span class="text-2xl"><i class="fa-solid fa-bell fa-fw"></i></span>
                    <span id="notifCount" class="hidden absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-coral-500 text-white text-xs font-bold flex items-center justify-center">0</span>
                </button>
                <div id="notifPanel" class="hidden absolute top-full right-0 mt-2 w-96 max-h-[500px] bg-white rounded-2xl border border-ink-900/10 shadow-xl overflow-hidden z-50">
                    <div class="p-4 border-b border-ink-900/10 flex justify-between items-center">
                        <strong class="font-display">Notifications</strong>
                        <a href="{{ route('notifications.index') }}" class="text-xs text-coral-600 font-semibold hover:underline">View all</a>
                    </div>
                    <div id="notifList" class="overflow-y-auto max-h-[400px]">
                        <div class="p-8 text-center text-sm text-ink-900/50">Loading...</div>
                    </div>
                </div>
            </div>
            <span class="text-sm text-ink-900/70">Hi, <strong>{{ auth()->user()->name }}</strong></span>
        </header>

        @if(session('success'))
            <div class="m-4 md:m-6 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="m-4 md:m-6 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl text-sm">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="m-4 md:m-6 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="p-4 md:p-6 lg:p-10">
            @yield('content')
        </div>
    </div>
</div>

@stack('scripts')

<script>
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarBackdrop').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarBackdrop').classList.add('hidden');
    document.body.style.overflow = '';
}

let notifPanelOpen = false;

function toggleNotifPanel() {
    const panel = document.getElementById('notifPanel');
    notifPanelOpen = !notifPanelOpen;
    panel.classList.toggle('hidden', !notifPanelOpen);
    if (notifPanelOpen) loadNotifications();
}

document.addEventListener('click', function(e) {
    const bell = document.getElementById('notifBell');
    if (bell && !bell.contains(e.target) && notifPanelOpen) {
        document.getElementById('notifPanel').classList.add('hidden');
        notifPanelOpen = false;
    }
});

async function loadNotifications() {
    try {
        const res = await fetch('{{ route('notifications.recent') }}');
        const data = await res.json();

        const countEl = document.getElementById('notifCount');
        if (data.unread_count > 0) {
            countEl.classList.remove('hidden');
            countEl.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
        } else {
            countEl.classList.add('hidden');
        }

        const list = document.getElementById('notifList');
        if (data.notifications.length === 0) {
            list.innerHTML = '<div class="p-8 text-center text-sm text-ink-900/50">No notifications yet</div>';
            return;
        }

        list.innerHTML = data.notifications.map(n => `
            <a href="${n.url}" class="flex items-start gap-3 p-4 border-b border-ink-900/5 hover:bg-cream ${!n.read_at ? 'bg-coral-50' : ''}">
                <div class="text-2xl">${n.icon}</div>
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-sm">${n.title}</div>
                    <div class="text-xs text-ink-900/60 mt-0.5">${n.message}</div>
                    <div class="text-xs text-ink-900/40 mt-1">${n.created_at}</div>
                </div>
                ${!n.read_at ? '<span class="flex-shrink-0 w-2 h-2 rounded-full bg-coral-500 mt-2"></span>' : ''}
            </a>
        `).join('');
    } catch (err) {
        console.error('Failed to load notifications', err);
    }
}

loadNotifications();
setInterval(loadNotifications, 30000);
</script>
</body>
</html>