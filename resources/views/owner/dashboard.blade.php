@extends('layouts.dashboard')
@section('title', 'My Dashboard')
@section('content')

@include('owner.partials.guide-modal')

<div class="flex items-start justify-between flex-wrap gap-2">
    <div>
        <h1 class="font-display font-black text-4xl">Welcome, {{ auth()->user()->name }}.</h1>
        <p class="text-ink-900/60">Here's how your listings are doing.</p>
    </div>
    <a href="{{ route('owner.guide.show') }}" target="_blank" class="px-4 py-2 border border-ink-200 rounded-lg text-sm font-bold text-ink-700 hover:bg-cream">
        <i class="fa-solid fa-circle-question fa-fw"></i> Dashboard Guide
    </a>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
    <style>
        @keyframes pzFlow { 0% { background-position: 0% 50% } 50% { background-position: 100% 50% } 100% { background-position: 0% 50% } }
        .pz-stat { background-size: 220% 220%; animation: pzFlow 9s ease-in-out infinite; color: #fff; box-shadow: 0 10px 24px -14px var(--pz-glow); transition: transform .2s ease; }
        .pz-stat:hover { transform: translateY(-3px); }
        .pz-stat-1 { background-image: linear-gradient(120deg, #0b1b34, #1d3f73, #0e7490, #0b1b34); --pz-glow: #1d3f73; }
        .pz-stat-2 { background-image: linear-gradient(120deg, #047857, #10b981, #0d9488, #047857); --pz-glow: #059669; }
        .pz-stat-3 { background-image: linear-gradient(120deg, #f97316, #ff6b57, #ec4899, #f97316); --pz-glow: #f97316; }
        .pz-stat-4 { background-image: linear-gradient(120deg, #6d28d9, #8b5cf6, #3b82f6, #6d28d9); --pz-glow: #7c3aed; }
        @media (prefers-reduced-motion: reduce) { .pz-stat { animation: none; } }
    </style>
    @foreach([
        ['Total properties', $stats['properties'], 'pz-stat-1', 'fa-building'],
        ['Active', $stats['active'], 'pz-stat-2', 'fa-circle-check'],
        ['Total views', number_format($stats['total_views']), 'pz-stat-3', 'fa-eye'],
        ['Total leads', $stats['total_leads'], 'pz-stat-4', 'fa-bullseye'],
    ] as [$l, $v, $c, $ic])
        <div class="pz-stat {{ $c }} p-5 rounded-2xl">
            <div class="text-xs uppercase tracking-wide text-white/80"><i class="fa-solid {{ $ic }} fa-fw"></i> {{ $l }}</div>
            <div class="font-display font-black text-3xl mt-2">{{ $v }}</div>
        </div>
    @endforeach
</div>

@if(($pgReports ?? collect())->isNotEmpty())
<style>
    @keyframes pzUp { from { opacity: 0; transform: translateY(14px) } to { opacity: 1; transform: none } }
    @keyframes pzPgFlow { 0% { background-position: 0% 50% } 50% { background-position: 100% 50% } 100% { background-position: 0% 50% } }
    .pz-card { opacity: 0; animation: pzUp .55s cubic-bezier(.2,.7,.2,1) forwards; transition: transform .2s ease, box-shadow .2s ease; }
    .pz-card:hover { transform: translateY(-3px); }
    .pz-pg { background-size: 220% 220%; animation: pzUp .55s cubic-bezier(.2,.7,.2,1) forwards, pzPgFlow 10s ease-in-out infinite; box-shadow: 0 12px 26px -16px var(--pz-glow); }
    .pz-pg-0 { background-image: linear-gradient(125deg, #0b1b34, #1d3f73, #0e7490, #0b1b34); --pz-glow: #1d3f73; }
    .pz-pg-1 { background-image: linear-gradient(125deg, #047857, #10b981, #0d9488, #047857); --pz-glow: #059669; }
    .pz-pg-2 { background-image: linear-gradient(125deg, #ea580c, #ff6b57, #ec4899, #ea580c); --pz-glow: #f97316; }
    .pz-pg-3 { background-image: linear-gradient(125deg, #6d28d9, #8b5cf6, #3b82f6, #6d28d9); --pz-glow: #7c3aed; }
    .pz-pg-4 { background-image: linear-gradient(125deg, #0369a1, #0ea5e9, #14b8a6, #0369a1); --pz-glow: #0284c7; }
    .pz-pg-5 { background-image: linear-gradient(125deg, #be123c, #f43f5e, #f59e0b, #be123c); --pz-glow: #e11d48; }
    .pz-tile { display: block; transition: transform .15s ease, background-color .15s ease; }
    .pz-tile:hover { transform: scale(1.06); background-color: rgba(255,255,255,.28); }
    .pz-row { transition: background-color .15s ease; }
    .pz-row:hover { background-color: rgba(255,255,255,.16); }
    .pz-bar { width: 0; transition: width 1.1s cubic-bezier(.2,.7,.2,1) .25s; }
    @media (prefers-reduced-motion: reduce) { .pz-card, .pz-pg { animation: none; opacity: 1; } .pz-bar { transition: none; } .pz-tile:hover { transform: none; } }
</style>
<div class="mt-6 flex items-center justify-between">
    <h2 class="font-display font-bold text-lg">Your PGs at a glance</h2>
    <span class="text-xs text-ink-900/50">{{ $pgReports->count() }} {{ $pgReports->count() === 1 ? 'property' : 'properties' }}</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mt-3">
    @foreach($pgReports as $r)
        @php
            $p = $r['property'];
            $occ = $r['occupancy'];
            $rooms = route('owner.rooms.index', ['property_id' => $p->id]);
            $tenantsUrl = route('owner.tenants.index', ['property' => $p->id]);
        @endphp
        <div class="pz-card pz-pg pz-pg-{{ $loop->index % 6 }} {{ $loop->index >= 6 ? 'hidden pz-more' : '' }} rounded-2xl p-4 text-white" style="animation-delay: {{ ($loop->index % 6) * 90 }}ms, 0s">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-display font-bold truncate">{{ $p->name }}</div>
                    <div class="text-xs text-white/75 truncate"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $p->locality?->name ?? 'Location not given' }}</div>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/25">{{ $p->is_active ? 'Live' : 'Hidden' }}</span>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <a href="{{ $rooms }}" class="pz-tile rounded-xl bg-white/15 py-1.5" title="All beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['beds'] }}">{{ $r['beds'] }}</div><div class="text-[10px] uppercase tracking-wide text-white/75 mt-1">Beds</div></a>
                <a href="{{ $rooms }}&beds=occupied" class="pz-tile rounded-xl bg-white/15 py-1.5" title="Filled beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['filled'] }}">{{ $r['filled'] }}</div><div class="text-[10px] uppercase tracking-wide text-white/75 mt-1">Filled</div></a>
                <a href="{{ $rooms }}&beds=vacant" class="pz-tile rounded-xl bg-white/15 py-1.5" title="Vacant beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['vacant'] }}">{{ $r['vacant'] }}</div><div class="text-[10px] uppercase tracking-wide text-white/75 mt-1">Vacant</div></a>
            </div>

            <div class="mt-3">
                <div class="flex justify-between text-[11px] text-white/80 mb-1"><span>Occupancy</span><span class="font-bold">{{ $occ }}%</span></div>
                <div class="h-2 rounded-full bg-white/25 overflow-hidden"><div class="pz-bar h-full rounded-full bg-white" data-width="{{ $occ }}"></div></div>
            </div>

            <dl class="mt-3 space-y-0.5 text-xs">
                <a href="{{ $tenantsUrl }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-white/75">Tenants</dt><dd class="font-semibold">{{ $r['tenants'] }}@if($r['on_notice']) <span class="text-amber-200">· {{ $r['on_notice'] }} on notice</span>@endif</dd></a>
                <a href="{{ route('owner.rent.index', ['property_id' => $p->id, 'status' => 'unpaid']) }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-white/75">Rent pending</dt><dd class="font-semibold {{ $r['rent_pending'] > 0 ? 'text-amber-200' : '' }}">@if($r['rent_pending'] > 0)₹{{ number_format($r['rent_pending']) }} <span class="font-normal text-white/70">({{ $r['rent_tenants'] }})</span>@else All clear <i class="fa-solid fa-check"></i>@endif</dd></a>
                <a href="{{ $tenantsUrl }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-white/75">Deposit pending</dt><dd class="font-semibold {{ $r['deposit_pending'] > 0 ? 'text-amber-200' : '' }}">{{ $r['deposit_pending'] > 0 ? '₹' . number_format($r['deposit_pending']) : 'None' }}</dd></a>
                <a href="{{ route('owner.tenants.index', ['property' => $p->id, 'kyc' => 'pending']) }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-white/75">KYC pending</dt><dd class="font-semibold {{ $r['kyc_pending'] > 0 ? 'text-amber-200' : '' }}">{{ $r['kyc_pending'] > 0 ? $r['kyc_pending'] . ' tenant' . ($r['kyc_pending'] > 1 ? 's' : '') : 'All done' }}</dd></a>
            </dl>

            <div class="mt-3 pt-3 border-t border-white/20 flex justify-between text-xs font-bold">
                <a href="{{ $tenantsUrl }}" class="hover:underline">Tenants →</a>
                <a href="{{ $rooms }}" class="text-white/80 hover:text-white hover:underline">Rooms &amp; beds →</a>
            </div>
        </div>
    @endforeach
</div>
@if($pgReports->count() > 6)
    <div class="mt-4 text-center">
        <button type="button" id="pgSeeAll" class="px-5 py-2.5 rounded-xl border border-ink-200 bg-white text-sm font-bold text-ink-800 hover:bg-cream transition" data-more="See all {{ $pgReports->count() }} PGs"><span>See all {{ $pgReports->count() }} PGs</span> <i class="fa-solid fa-chevron-down fa-fw"></i></button>
    </div>
@endif
<script>
(function () {
    var seeAll = document.getElementById('pgSeeAll');
    if (seeAll) seeAll.addEventListener('click', function () {
        var open = seeAll.dataset.open === '1';
        document.querySelectorAll('.pz-more').forEach(function (c) { c.classList.toggle('hidden', open); });
        seeAll.dataset.open = open ? '' : '1';
        seeAll.querySelector('span').textContent = open ? seeAll.dataset.more : 'Show less';
        seeAll.querySelector('i').className = 'fa-solid fa-fw ' + (open ? 'fa-chevron-down' : 'fa-chevron-up');
        if (!open) { var first = document.querySelector('.pz-more'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    });
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    requestAnimationFrame(function () { document.querySelectorAll('.pz-bar').forEach(function (b) { b.style.width = b.dataset.width + '%'; }); });
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var to = parseInt(el.dataset.count, 10) || 0;
        if (reduce || to === 0) return;
        var start = null;
        el.textContent = '0';
        function step(t) { if (!start) start = t; var k = Math.min(1, (t - start) / 900); el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); }
        requestAnimationFrame(step);
    });
})();
</script>
@endif
<style>
    @keyframes pzHead { 0% { background-position: 0% 50% } 50% { background-position: 100% 50% } 100% { background-position: 0% 50% } }
    .pz-head { background-size: 220% 220%; animation: pzHead 10s ease-in-out infinite; }
    .pz-head-props { background-image: linear-gradient(120deg, #0b1b34, #1d3f73, #0e7490, #0b1b34); }
    .pz-head-open { background-image: linear-gradient(120deg, #047857, #10b981, #0d9488, #047857); }
    .pz-head-lock { background-image: linear-gradient(120deg, #b45309, #f59e0b, #f97316, #b45309); }
    .pz-item { transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
    .pz-item:hover { transform: translateY(-2px); box-shadow: 0 8px 18px -12px rgba(15, 23, 42, .35); border-color: rgba(15, 23, 42, .18); }
    .pz-scroll { max-height: 26rem; overflow-y: auto; }
    @media (prefers-reduced-motion: reduce) { .pz-head { animation: none; } .pz-item:hover { transform: none; } }
</style>

{{-- Your properties: small rows, with the public page and Edit one tap away --}}
<div class="mt-10 rounded-2xl border border-ink-900/10 bg-white overflow-hidden">
    <div class="pz-head pz-head-props px-5 py-4 flex flex-wrap items-center justify-between gap-3 text-white">
        <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-house-chimney fa-fw"></i> Your properties</h2>
        <div class="flex items-center gap-2">
            <a href="{{ route('owner.properties.index') }}" class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-sm font-semibold transition">See all</a>
            <a href="{{ route('owner.properties.create') }}" class="px-3 py-1.5 rounded-lg bg-white text-ink-900 text-sm font-bold hover:bg-cream transition">+ List new property</a>
        </div>
    </div>
    <div class="p-4">
        @if($properties->isEmpty())
            <p class="text-ink-900/50 text-center py-10">No properties yet. <a href="{{ route('owner.properties.create') }}" class="text-coral-600 font-semibold">Add your first one</a>.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($properties as $p)
                    <div class="pz-item flex items-center gap-3 p-3 rounded-xl border border-ink-900/10">
                        <div class="shrink-0 w-10 h-10 rounded-xl flex items-center justify-center font-display font-black text-white bg-gradient-to-br from-ink-900 to-sky-600">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-sm truncate">{{ $p->name }}</div>
                            <div class="text-xs text-ink-900/50 truncate">{{ $p->locality?->name ?? 'Location not given' }} · <i class="fa-solid fa-eye fa-fw"></i> {{ number_format($p->view_count) }}</div>
                        </div>
                        <span class="shrink-0 w-2 h-2 rounded-full {{ $p->is_active ? 'bg-emerald-500' : 'bg-ink-300' }}" title="{{ $p->is_active ? 'Live' : 'Hidden' }}"></span>
                        @if($p->is_active && $p->slug)
                            <a href="{{ route('property.show', $p->slug) }}" target="_blank" rel="noopener" class="shrink-0 w-8 h-8 rounded-lg border border-ink-900/10 flex items-center justify-center text-ink-700 hover:bg-cream" title="View on the website"><i class="fa-solid fa-arrow-up-right-from-square text-xs"></i></a>
                        @endif
                        <a href="{{ route('owner.properties.edit', $p) }}" class="shrink-0 w-8 h-8 rounded-lg bg-coral-500 hover:bg-coral-600 flex items-center justify-center text-white" title="Edit"><i class="fa-solid fa-pen text-xs"></i></a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Two lists side by side. No phone number or email is ever printed here: numbers are on the Leads page, after a lead is unlocked. --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
    <div class="rounded-2xl border border-ink-900/10 bg-white overflow-hidden">
        <div class="pz-head pz-head-open px-5 py-4 flex items-center justify-between text-white">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-lock-open fa-fw"></i> Recent unlocked leads</h2>
            <a href="{{ route('owner.leads.index', ['tab' => 'unlocked']) }}" class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-sm font-semibold transition">All →</a>
        </div>
        <div class="p-4 pz-scroll space-y-2">
            @forelse($recentLeads as $lead)
                <a href="{{ route('owner.leads.show', $lead) }}" class="pz-item flex items-center gap-3 p-3 rounded-xl border border-ink-900/10">
                    <div class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center font-display font-black text-white bg-gradient-to-br from-emerald-500 to-teal-600">{{ mb_strtoupper(mb_substr($lead->name, 0, 1)) }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-sm truncate">{{ $lead->name }}</div>
                        <div class="text-xs text-ink-900/50 truncate"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $lead->preferred_locality ?: ($lead->preferred_city ?: ($lead->property?->name ?? 'Location not given')) }}</div>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">Unlocked</span>
                        <div class="text-[11px] text-ink-900/40 mt-1">{{ $lead->created_at->diffForHumans(null, true) }}</div>
                    </div>
                </a>
            @empty
                <p class="text-ink-900/50 text-sm py-6 text-center">No unlocked leads yet. Unlock one from the Leads page and it will show here.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-2xl border border-ink-900/10 bg-white overflow-hidden">
        <div class="pz-head pz-head-lock px-5 py-4 flex items-center justify-between text-white">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-lock fa-fw"></i> Recent locked leads</h2>
            <a href="{{ route('owner.leads.index') }}" class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-sm font-semibold transition">Unlock →</a>
        </div>
        <div class="p-4 pz-scroll space-y-2">
            @forelse($lockedLeads as $lead)
                <a href="{{ route('owner.leads.index') }}" class="pz-item flex items-center gap-3 p-3 rounded-xl border border-ink-900/10">
                    <div class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center font-display font-black text-white bg-gradient-to-br from-amber-500 to-orange-600">{{ mb_strtoupper(mb_substr($lead->name, 0, 1)) }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-sm truncate">{{ $lead->name }}</div>
                        <div class="text-xs text-ink-900/50 truncate"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $lead->preferred_locality ?: ($lead->preferred_city ?: ($lead->property?->name ?? 'Location not given')) }}</div>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold"><i class="fa-solid fa-lock fa-fw"></i> Unlock</span>
                        <div class="text-[11px] text-ink-900/40 mt-1">{{ $lead->created_at->diffForHumans(null, true) }}</div>
                    </div>
                </a>
            @empty
                <p class="text-ink-900/50 text-sm py-6 text-center">No new leads waiting for you right now.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection