@extends('layouts.dashboard')
@section('title', 'PG Analytics')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush

@section('content')
@php
    $k = $kpi;
    $inr = fn ($n) => '₹' . number_format((float) $n);
    $hasMoney = array_sum($collected) > 0 || array_sum($billed) > 0;
    $url = fn (array $q = []) => route('owner.analytics', array_filter(array_merge(['pg' => $propertyId, 'months' => $months], $q), fn ($v) => $v !== null && $v !== ''));
@endphp

<style>
    @keyframes pzFlow { 0% { background-position: 0% 50% } 50% { background-position: 100% 50% } 100% { background-position: 0% 50% } }
    @keyframes pzUp { from { opacity: 0; transform: translateY(12px) } to { opacity: 1; transform: none } }
    .pz-kpi { background-size: 220% 220%; animation: pzFlow 10s ease-in-out infinite, pzUp .5s ease-out both; color: #fff; box-shadow: 0 12px 26px -16px var(--g); transition: transform .2s ease; }
    .pz-kpi:hover { transform: translateY(-3px); }
    .pz-k1 { background-image: linear-gradient(125deg, #047857, #10b981, #0d9488, #047857); --g: #059669; }
    .pz-k2 { background-image: linear-gradient(125deg, #0b1b34, #1d3f73, #0e7490, #0b1b34); --g: #1d3f73; }
    .pz-k3 { background-image: linear-gradient(125deg, #ea580c, #ff6b57, #ec4899, #ea580c); --g: #f97316; }
    .pz-k4 { background-image: linear-gradient(125deg, #6d28d9, #8b5cf6, #3b82f6, #6d28d9); --g: #7c3aed; }
    .pz-k5 { background-image: linear-gradient(125deg, #0369a1, #0ea5e9, #14b8a6, #0369a1); --g: #0284c7; }
    .pz-k6 { background-image: linear-gradient(125deg, #be123c, #f43f5e, #f59e0b, #be123c); --g: #e11d48; }
    .pz-panel { animation: pzUp .55s ease-out both; }
    .pz-bar { width: 0; transition: width 1.1s cubic-bezier(.2, .7, .2, 1) .2s; }
    @media (prefers-reduced-motion: reduce) { .pz-kpi, .pz-panel { animation: none; } .pz-bar { transition: none; } .pz-kpi:hover { transform: none; } }
</style>

{{-- Title and filters --}}
<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="font-display font-black text-4xl"><i class="fa-solid fa-chart-column fa-fw"></i> PG Analytics</h1>
        <p class="text-ink-900/60 mt-1">Money, beds, tenants and leads of {{ $propertyId ? 'this PG' : 'all your PGs' }}, in one place.</p>
    </div>
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <select name="pg" onchange="this.form.submit()" class="px-3 py-2.5 rounded-xl border border-ink-200 bg-white text-sm font-semibold max-w-[16rem]">
            <option value="">All PGs ({{ $properties->count() }})</option>
            @foreach($properties as $p)
                <option value="{{ $p->id }}" @selected($propertyId === $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
        <select name="months" onchange="this.form.submit()" class="px-3 py-2.5 rounded-xl border border-ink-200 bg-white text-sm font-semibold">
            @foreach(range(1, 12) as $m)
                <option value="{{ $m }}" @selected($months === $m)>Last {{ $m }} {{ $m === 1 ? 'month' : 'months' }}</option>
            @endforeach
        </select>
    </form>
</div>

@if($properties->isEmpty())
    <div class="mt-8 bg-white rounded-2xl border border-ink-900/10 p-12 text-center">
        <i class="fa-solid fa-house text-4xl text-ink-900/20 mb-3 block"></i>
        <p class="text-ink-900/60">No properties yet. <a href="{{ route('owner.properties.create') }}" class="text-coral-600 font-semibold">+ List new property</a> and the numbers will start here.</p>
    </div>
@else

{{-- KPI cards --}}
<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mt-6">
    <a href="{{ '#revenueCard' }}" class="pz-kpi pz-k1 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-indian-rupee-sign fa-fw"></i> Collected this month</div>
        <div class="font-display font-black text-2xl mt-2">{{ $inr($k['this_month']) }}</div>
        <div class="text-xs mt-1 text-white/85">
            @if($k['change'] === null) nothing collected last month
            @elseif($k['change'] >= 0) <i class="fa-solid fa-arrow-trend-up"></i> {{ $k['change'] }}% more than last month
            @else <i class="fa-solid fa-arrow-trend-down"></i> {{ abs($k['change']) }}% less than last month @endif
        </div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
    <a href="{{ '#revenueCard' }}" class="pz-kpi pz-k2 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-wallet fa-fw"></i> Collected, last {{ $months }} {{ $months === 1 ? 'month' : 'months' }}</div>
        <div class="font-display font-black text-2xl mt-2">{{ $inr($k['period_total']) }}</div>
        <div class="text-xs mt-1 text-white/85">{{ $months > 1 ? $inr($k['period_total'] / $months) . ' a month on average' : 'tap to see the graph' }}</div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
    <a href="{{ route('owner.rent.index', ['status' => 'unpaid', 'property_id' => $propertyId]) }}" class="pz-kpi pz-k3 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-hourglass-half fa-fw"></i> Rent pending</div>
        <div class="font-display font-black text-2xl mt-2">{{ $inr($k['pending']) }}</div>
        <div class="text-xs mt-1 text-white/85">still to collect</div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
    <a href="{{ route('owner.rooms.index', ['property_id' => $propertyId]) }}" class="pz-kpi pz-k4 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-bed fa-fw"></i> Occupancy</div>
        <div class="font-display font-black text-2xl mt-2">{{ $k['occupancy'] }}%</div>
        <div class="text-xs mt-1 text-white/85">{{ $k['filled'] }} of {{ $k['beds'] }} beds filled</div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
    <a href="{{ route('owner.tenants.index', ['property' => $propertyId]) }}" class="pz-kpi pz-k5 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-users fa-fw"></i> Tenants</div>
        <div class="font-display font-black text-2xl mt-2">{{ $k['tenants'] }}</div>
        <div class="text-xs mt-1 text-white/85">{{ $k['vacant'] }} {{ $k['vacant'] === 1 ? 'bed' : 'beds' }} vacant</div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
    <a href="{{ route('owner.leads.index') }}" class="pz-kpi pz-k6 rounded-2xl p-4 block relative group">
        <div class="text-[11px] uppercase tracking-wide text-white/80"><i class="fa-solid fa-bullseye fa-fw"></i> Leads</div>
        <div class="font-display font-black text-2xl mt-2">{{ $k['leads'] }}</div>
        <div class="text-xs mt-1 text-white/85">{{ $k['closed'] }} closed</div>
        <i class="fa-solid fa-arrow-right absolute top-4 right-4 text-xs opacity-0 group-hover:opacity-90 transition"></i>
    </a>
</div>

{{-- Monthly revenue --}}
<div id="revenueCard" class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5 mt-6 scroll-mt-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-chart-line fa-fw text-emerald-600"></i> Monthly revenue</h2>
        <div class="flex items-center gap-4 text-xs text-ink-900/60">
            <span><span class="inline-block w-3 h-3 rounded-sm align-middle" style="background:#10b981"></span> Collected</span>
            <span><span class="inline-block w-3 h-3 rounded-full align-middle" style="background:#1d3f73"></span> Billed</span>
        </div>
    </div>
    <p class="text-sm text-ink-900/60 mb-3">Rent that came in each month, against what was billed for it.</p>
    @if($hasMoney)
        <div class="h-72"><canvas id="revenueChart"></canvas></div>
    @else
        <p class="text-center text-ink-900/50 py-16">No rent collected or billed in these {{ $months }} months yet.</p>
    @endif
</div>

{{-- Revenue by PG and how it was paid --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    <div class="pz-panel lg:col-span-2 bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-ranking-star fa-fw text-amber-500"></i> Revenue by PG</h2>
        <p class="text-sm text-ink-900/60 mb-3">Rent collected in the last {{ $months }} months</p>
        @if($rows->where('collected', '>', 0)->isNotEmpty())
            <div style="height: {{ max(14, min($rows->where('collected', '>', 0)->count(), 10) * 3.1) }}rem"><canvas id="pgRevenueChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No rent collected yet.</p>
        @endif
    </div>
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-credit-card fa-fw text-violet-600"></i> How rent was paid</h2>
        <p class="text-sm text-ink-900/60 mb-3">UPI, cash and online</p>
        @if(count($by_method))
            <div class="h-60"><canvas id="methodChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No payments yet.</p>
        @endif
    </div>
</div>

{{-- Beds, rent status, tenants --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-bed fa-fw text-sky-600"></i> Beds</h2>
        <p class="text-sm text-ink-900/60 mb-3">Filled and vacant right now</p>
        @if($k['beds'] > 0)
            <div class="h-56 relative"><canvas id="bedsChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"><div class="font-display font-black text-3xl">{{ $k['occupancy'] }}%</div><div class="text-[11px] uppercase tracking-wide text-ink-900/50">occupied</div></div>
            </div>
        @else
            <p class="text-center text-ink-900/50 py-12">No beds set up yet. <a href="{{ route('owner.rooms.index') }}" class="text-coral-600 font-semibold">Add rooms</a></p>
        @endif
    </div>
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-receipt fa-fw text-rose-500"></i> This month's rent</h2>
        <p class="text-sm text-ink-900/60 mb-3">Bills of {{ now()->format('F') }} by status</p>
        @if(array_sum($rent_status) > 0)
            <div class="h-56"><canvas id="statusChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No bills for {{ now()->format('F') }} yet.</p>
        @endif
    </div>
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-people-arrows fa-fw text-teal-600"></i> Tenants coming and going</h2>
        <p class="text-sm text-ink-900/60 mb-3">Move-ins and move-outs each month</p>
        @if(array_sum($move_ins) + array_sum($move_outs) > 0)
            <div class="h-56"><canvas id="movementChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No move-ins or move-outs in these months.</p>
        @endif
    </div>
</div>

{{-- Leads and credits --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-bullseye fa-fw text-coral-500"></i> Leads each month</h2>
        <p class="text-sm text-ink-900/60 mb-3">New enquiries for your PGs</p>
        @if(array_sum($leads_by_month) > 0)
            <div class="h-56"><canvas id="leadsChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No new leads in these months.</p>
        @endif
    </div>
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-star fa-fw text-amber-500"></i> Lead quality</h2>
        <p class="text-sm text-ink-900/60 mb-3">Direct, verified and more</p>
        @if(array_sum($lead_types['data']) > 0)
            <div class="h-56"><canvas id="typesChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-12">No leads yet.</p>
        @endif
    </div>
    <div class="pz-panel bg-white rounded-2xl border border-ink-900/10 p-5">
        <div class="flex items-start justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-coins fa-fw text-amber-600"></i> Credits used</h2>
                <p class="text-sm text-ink-900/60 mb-3">Spent to unlock leads</p>
            </div>
            <div class="text-right"><div class="font-display font-black text-xl">{{ number_format($k['balance']) }}</div><div class="text-[10px] uppercase tracking-wide text-ink-900/50">balance</div></div>
        </div>
        @if(array_sum($credits) > 0)
            <div class="h-48"><canvas id="creditChart"></canvas></div>
        @else
            <p class="text-center text-ink-900/50 py-10">No credits spent in these months.</p>
        @endif
    </div>
</div>

{{-- Every PG --}}
<div class="pz-panel bg-white rounded-2xl border border-ink-900/10 mt-6 overflow-hidden">
    <div class="px-5 py-4 border-b border-ink-900/5 flex items-center justify-between">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-house fa-fw"></i> PG by PG</h2>
        <span class="text-xs text-ink-900/50">Collected is for the last {{ $months }} months</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[860px]">
            <thead>
                <tr class="text-left text-[11px] uppercase tracking-wide text-ink-900/50 bg-ink-900/[0.02]">
                    <th class="px-5 py-3">PG</th>
                    <th class="px-3 py-3 w-48">Occupancy</th>
                    <th class="px-3 py-3 text-right">Tenants</th>
                    <th class="px-3 py-3 text-right">Collected</th>
                    <th class="px-3 py-3 text-right">This month</th>
                    <th class="px-3 py-3 text-right">Pending</th>
                    <th class="px-3 py-3 text-right">Leads</th>
                    <th class="px-5 py-3 text-right">Views</th>
                </tr>
            </thead>
            <tbody>
                @php $best = max(1, (float) $rows->max('collected')); @endphp
                @foreach($rows as $r)
                    @php $occColor = $r['occupancy'] >= 80 ? 'bg-emerald-500' : ($r['occupancy'] >= 50 ? 'bg-amber-500' : 'bg-rose-500'); @endphp
                    <tr class="border-t border-ink-900/5 hover:bg-ink-900/[0.02]">
                        <td class="px-5 py-3">
                            <a href="{{ $url(['pg' => $r['id']]) }}" class="font-semibold hover:text-coral-600">{{ $r['name'] }}</a>
                            <div class="text-xs text-ink-900/50">{{ $r['area'] ?? 'Location not given' }} · {{ $r['live'] ? 'Live' : 'Hidden' }}</div>
                        </td>
                        <td class="px-3 py-3">
                            @if($r['beds'] > 0)
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 rounded-full bg-ink-900/10 overflow-hidden"><div class="pz-bar h-full rounded-full {{ $occColor }}" data-width="{{ $r['occupancy'] }}"></div></div>
                                    <span class="text-xs font-bold w-9 text-right">{{ $r['occupancy'] }}%</span>
                                </div>
                                <div class="text-[11px] text-ink-900/50 mt-0.5">{{ $r['filled'] }} filled · {{ $r['vacant'] }} vacant</div>
                            @else
                                <span class="text-xs text-ink-900/40">No beds set up</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right font-semibold">{{ $r['tenants'] }}</td>
                        <td class="px-3 py-3 text-right">
                            <div class="font-bold text-emerald-700">{{ $inr($r['collected']) }}</div>
                            <div class="h-1 rounded-full bg-ink-900/10 mt-1 overflow-hidden"><div class="pz-bar h-full bg-emerald-500" data-width="{{ round($r['collected'] * 100 / $best) }}"></div></div>
                        </td>
                        <td class="px-3 py-3 text-right font-semibold">{{ $inr($r['this_month']) }}</td>
                        <td class="px-3 py-3 text-right font-bold {{ $r['pending'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $r['pending'] > 0 ? $inr($r['pending']) : 'Clear' }}</td>
                        <td class="px-3 py-3 text-right">{{ $r['leads'] }}@if($r['closed']) <span class="text-emerald-700 text-xs">· {{ $r['closed'] }} closed</span>@endif</td>
                        <td class="px-5 py-3 text-right text-ink-900/60">{{ number_format($r['views']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endif

@push('scripts')
<script>
(function () {
    if (typeof Chart === 'undefined') { return; }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.color = '#64748b';
    Chart.defaults.animation = reduce ? false : { duration: 900, easing: 'easeOutQuart' };
    var inr = function (v) { return '₹' + Number(v).toLocaleString('en-IN'); };
    var grid = { color: 'rgba(15, 23, 42, .06)' };
    var labels = @json($labels);
    var C = { green: '#10b981', navy: '#1d3f73', coral: '#ff6b57', violet: '#8b5cf6', amber: '#f59e0b', sky: '#0ea5e9', teal: '#14b8a6', rose: '#f43f5e', slate: '#94a3b8' };
    function el(id) { return document.getElementById(id); }
    function gradient(ctx, a, b) { var g = ctx.createLinearGradient(0, 0, 0, 300); g.addColorStop(0, a); g.addColorStop(1, b); return g; }
    var moneyOpts = { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + inr(c.parsed.y !== undefined ? c.parsed.y : c.parsed.x); } } };

    if (el('revenueChart')) {
        var ctx = el('revenueChart').getContext('2d');
        new Chart(ctx, {
            data: {
                labels: labels,
                datasets: [
                    { type: 'bar', label: 'Collected', data: @json($collected), backgroundColor: gradient(ctx, '#10b981', '#6ee7b7'), borderRadius: 8, maxBarThickness: 46 },
                    { type: 'line', label: 'Billed', data: @json($billed), borderColor: C.navy, backgroundColor: C.navy, borderWidth: 3, cubicInterpolationMode: 'monotone', pointRadius: 4, pointHoverRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: moneyOpts },
                scales: { y: { beginAtZero: true, grid: grid, ticks: { callback: function (v) { return v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v; } } }, x: { grid: { display: false } } } }
        });
    }

    @php $revRows = $rows->where('collected', '>', 0)->take(10)->values(); @endphp
    if (el('pgRevenueChart')) {
        new Chart(el('pgRevenueChart'), {
            type: 'bar',
            data: { labels: @json($revRows->pluck('name')), datasets: [{ label: 'Collected', data: @json($revRows->pluck('collected')),
                backgroundColor: ['#10b981', '#1d3f73', '#ff6b57', '#8b5cf6', '#0ea5e9', '#f59e0b', '#14b8a6', '#f43f5e', '#6366f1', '#84cc16'], borderRadius: 8, maxBarThickness: 28 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: moneyOpts },
                scales: { x: { beginAtZero: true, grid: grid, ticks: { callback: function (v) { return v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v; } } }, y: { grid: { display: false } } } }
        });
    }

    var methodNames = { upi: 'UPI', cash: 'Cash', razorpay: 'Online (Razorpay)', card: 'Card', bank_transfer: 'Bank transfer', cheque: 'Cheque', other: 'Other' };
    @php $methodKeys = array_keys($by_method); @endphp
    if (el('methodChart')) {
        var mk = @json($methodKeys);
        new Chart(el('methodChart'), {
            type: 'doughnut',
            data: { labels: mk.map(function (k) { return methodNames[k] || k; }), datasets: [{ data: @json(array_values($by_method)), backgroundColor: [C.violet, C.green, C.sky, C.amber, C.coral, C.slate], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + inr(c.parsed); } } } } }
        });
    }

    if (el('bedsChart')) {
        new Chart(el('bedsChart'), {
            type: 'doughnut',
            data: { labels: ['Filled', 'Vacant'], datasets: [{ data: [{{ (int) $k['filled'] }}, {{ (int) $k['vacant'] }}], backgroundColor: [C.green, '#e2e8f0'], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (el('statusChart')) {
        new Chart(el('statusChart'), {
            type: 'doughnut',
            data: { labels: ['Paid', 'Part paid', 'Unpaid'], datasets: [{ data: [{{ $rent_status['paid'] }}, {{ $rent_status['partial'] }}, {{ $rent_status['pending'] }}], backgroundColor: [C.green, C.amber, C.rose], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (el('movementChart')) {
        new Chart(el('movementChart'), {
            type: 'bar',
            data: { labels: labels, datasets: [
                { label: 'Moved in', data: @json($move_ins), backgroundColor: C.teal, borderRadius: 6, maxBarThickness: 22 },
                { label: 'Moved out', data: @json($move_outs), backgroundColor: C.rose, borderRadius: 6, maxBarThickness: 22 } ] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: grid }, x: { grid: { display: false } } } }
        });
    }

    if (el('leadsChart')) {
        var lc = el('leadsChart').getContext('2d');
        new Chart(lc, {
            type: 'line',
            data: { labels: labels, datasets: [{ label: 'Leads', data: @json($leads_by_month), borderColor: C.coral, backgroundColor: gradient(lc, 'rgba(255,107,87,.35)', 'rgba(255,107,87,0)'), fill: true, borderWidth: 3, cubicInterpolationMode: 'monotone', pointRadius: 4 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: grid }, x: { grid: { display: false } } } }
        });
    }

    if (el('typesChart')) {
        new Chart(el('typesChart'), {
            type: 'doughnut',
            data: { labels: @json($lead_types['labels']), datasets: [{ data: @json($lead_types['data']), backgroundColor: [C.navy, C.coral, C.green, C.violet, C.amber], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (el('creditChart')) {
        new Chart(el('creditChart'), {
            type: 'bar',
            data: { labels: labels, datasets: [{ label: 'Credits', data: @json($credits), backgroundColor: C.amber, borderRadius: 6, maxBarThickness: 26 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: grid }, x: { grid: { display: false } } } }
        });
    }

    requestAnimationFrame(function () { document.querySelectorAll('.pz-bar').forEach(function (b) { b.style.width = b.dataset.width + '%'; }); });
})();
</script>
@endpush

@endsection
