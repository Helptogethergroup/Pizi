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
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.dashboard') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Dashboard</a>
                <a href="{{ route('admin.analytics.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.analytics.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-line fa-fw"></i> Analytics</a>
              <a href="/admin/chat-analytics" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->path() === 'admin/chat-analytics' ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-comment-dots fa-fw"></i> Chat Analytics</a>
                <a href="{{ route('admin.properties.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.properties.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-house fa-fw"></i> Properties</a>
                <a href="{{ route('admin.properties.create') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5">+ Add Property</a>
                @php
                    $pendingReports = \App\Models\LeadReport::where('status', 'pending')->count();
                @endphp
                <a href="{{ route('admin.lead-reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.lead-reports.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-flag fa-fw"></i> Lead reports @if($pendingReports > 0)<span class="ml-auto text-xs bg-rose-500 text-white rounded-full px-2 py-0.5">{{ $pendingReports }}</span>@endif</a>
                <a href="{{ route('admin.lead-insights.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.lead-insights.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Lead insights</a>
                <a href="{{ route('admin.leads.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.leads.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-bullseye fa-fw"></i> All Leads</a>
                <a href="{{ route('admin.telecallers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.telecallers.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-phone fa-fw"></i> Telecallers</a>
                <a href="{{ route('admin.ad-lead-forms.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.ad-lead-forms.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-clipboard-list fa-fw"></i> Ad Form Mapping</a>
                <a href="{{ route('admin.invoices.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.invoices.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-receipt fa-fw"></i> Invoices</a>
                <a href="{{ route('leads.manual.create') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('leads.manual.*') ? 'bg-cream/10 text-coral-500' : '' }}">+ Add Lead</a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.users.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-users fa-fw"></i> Users</a>
                <a href="{{ route('admin.users.activity') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.users.activity') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> Login Activity</a>
                <a href="{{ route('admin.wallets.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.wallets.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-sack-dollar fa-fw"></i> Lead Wallets</a>
                <a href="{{ route('admin.bed-plans.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.bed-plans.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-bed fa-fw"></i> Bed Plan</a>
                <a href="{{ route('admin.app-updates') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.app-updates*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-mobile-screen fa-fw"></i> App Messages</a>
                <a href="{{ route('admin.pricing.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.pricing.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-dollar-sign fa-fw"></i> Pricing</a>
                <a href="{{ route('admin.blogs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.blogs.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-pen-to-square fa-fw"></i> Blogs</a>
                <a href="{{ route('admin.field-tracker.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.field-tracker.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-car fa-fw"></i> Field Tracker</a>
                <a href="{{ route('admin.packages.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.packages.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-credit-card fa-fw"></i> Packages</a>

                <div class="mt-4 mb-2 px-3 text-xs font-bold uppercase text-cream/40">PG Management</div>
                <a href="{{ route('admin.rooms.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.rooms.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-bed fa-fw"></i> All Rooms</a>
                <a href="{{ route('admin.agreements.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.agreements.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-file-lines fa-fw"></i> All Agreements</a>
                <a href="{{ route('admin.pg.overview') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.pg.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-chart-column fa-fw"></i> PG Overview</a>
                <a href="{{ route('admin.tenants.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.tenants.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-users fa-fw"></i> All Tenants</a>
                <a href="{{ route('admin.rent.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.rent.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-sack-dollar fa-fw"></i> All Rent Bills</a>
                <a href="{{ route('admin.complaints.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.complaints.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-screwdriver-wrench fa-fw"></i> All Complaints</a>
                <a href="{{ route('admin.reviews.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ request()->routeIs('admin.reviews.*') ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-star fa-fw" style="color:#f59e0b"></i> Reviews</a>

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
                        'Tenants & rent' => [
                            ['Agreements', 'file-lines', 'owner.agreements.index', $r('owner.agreements.*'), $me->hasFeature('agreements')],
                            ['Bill Archive', 'box-archive', 'owner.rent.archive', $r('owner.rent.archive'), $isOwner],
                            ['Complaints', 'screwdriver-wrench', 'owner.complaints.index', $r('owner.complaints.*'), $me->hasFeature('complaints')],
                            ['My Tenants', 'users', 'owner.tenants.index', $r('owner.tenants.*'), $me->hasFeature('tenants')],
                            ['Rent Collection', 'sack-dollar', 'owner.rent.index', $r('owner.rent.*') && !$r('owner.rent.archive'), $me->hasFeature('rent')],
                            ['Tenant Notices', 'bullhorn', 'owner.notices.index', $r('owner.notices.*'), true],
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
                    <div class="pz-nav-group">
                        @if($group !== '')<div class="mt-4 mb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-cream/40 pz-nav-label">{{ $group }}</div>@endif
                        @foreach($items as [$label, $icon, $routeName, $active])
                            <a href="{{ route($routeName) }}" data-nav="{{ strtolower($label) }}" class="pz-nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-cream/5 {{ $active ? 'bg-cream/10 text-coral-500' : '' }}"><i class="fa-solid fa-{{ $icon }} fa-fw"@if($icon === 'star') style="color:#f59e0b"@endif></i> {{ $label }}</a>
                        @endforeach
                    </div>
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
                groups.forEach(function (g) { var vis = Array.prototype.some.call(g.querySelectorAll('.pz-nav-link'), function (a) { return a.style.display !== 'none'; }); g.style.display = vis ? '' : 'none'; });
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