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

@if(($pgReports ?? collect())->isNotEmpty())
<style>
    @keyframes pzUp { from { opacity: 0; transform: translateY(14px) } to { opacity: 1; transform: none } }
    .pz-card { opacity: 0; animation: pzUp .55s cubic-bezier(.2,.7,.2,1) forwards; transition: transform .2s ease, box-shadow .2s ease; }
    .pz-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px -12px rgba(15, 23, 42, .25); }
    .pz-bar { width: 0; transition: width 1.1s cubic-bezier(.2,.7,.2,1) .25s; }
    @media (prefers-reduced-motion: reduce) { .pz-card { animation: none; opacity: 1; } .pz-bar { transition: none; } }
</style>
<div class="mt-6 flex items-center justify-between">
    <h2 class="font-display font-bold text-lg">Your PGs at a glance</h2>
    @if($pgReports->count() > 6)<a href="{{ route('owner.properties.index') }}" class="text-coral-600 text-sm font-semibold">All {{ $pgReports->count() }} →</a>@endif
</div>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mt-3">
    @foreach($pgReports->take(6) as $r)
        @php
            $p = $r['property'];
            $occ = $r['occupancy'];
            $occColor = $occ >= 80 ? 'bg-emerald-500' : ($occ >= 50 ? 'bg-amber-500' : 'bg-rose-500');
        @endphp
        <div class="pz-card bg-white rounded-2xl border border-ink-900/10 p-4" style="animation-delay: {{ $loop->index * 90 }}ms">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-display font-bold truncate">{{ $p->name }}</div>
                    <div class="text-xs text-ink-900/50 truncate"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $p->locality?->name ?? 'Location not given' }}</div>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $p->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-ink-100 text-ink-600' }}">{{ $p->is_active ? 'Live' : 'Hidden' }}</span>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-ink-900/[0.04] py-1.5"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['beds'] }}">{{ $r['beds'] }}</div><div class="text-[10px] uppercase tracking-wide text-ink-900/50 mt-1">Beds</div></div>
                <div class="rounded-xl bg-emerald-50 py-1.5"><div class="font-display font-black text-xl leading-none text-emerald-700" data-count="{{ $r['filled'] }}">{{ $r['filled'] }}</div><div class="text-[10px] uppercase tracking-wide text-emerald-700/70 mt-1">Filled</div></div>
                <div class="rounded-xl bg-sky-50 py-1.5"><div class="font-display font-black text-xl leading-none text-sky-700" data-count="{{ $r['vacant'] }}">{{ $r['vacant'] }}</div><div class="text-[10px] uppercase tracking-wide text-sky-700/70 mt-1">Vacant</div></div>
            </div>

            <div class="mt-3">
                <div class="flex justify-between text-[11px] text-ink-900/60 mb-1"><span>Occupancy</span><span class="font-bold">{{ $occ }}%</span></div>
                <div class="h-2 rounded-full bg-ink-900/10 overflow-hidden"><div class="pz-bar h-full rounded-full {{ $occColor }}" data-width="{{ $occ }}"></div></div>
            </div>

            <dl class="mt-3 space-y-1.5 text-xs">
                <div class="flex justify-between"><dt class="text-ink-900/60">Tenants</dt><dd class="font-semibold">{{ $r['tenants'] }}@if($r['on_notice']) <span class="text-amber-600">· {{ $r['on_notice'] }} on notice</span>@endif</dd></div>
                <div class="flex justify-between"><dt class="text-ink-900/60">Rent pending</dt><dd class="font-semibold {{ $r['rent_pending'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">@if($r['rent_pending'] > 0)₹{{ number_format($r['rent_pending']) }} <span class="font-normal text-ink-900/50">({{ $r['rent_tenants'] }})</span>@else All clear <i class="fa-solid fa-check"></i>@endif</dd></div>
                <div class="flex justify-between"><dt class="text-ink-900/60">Deposit pending</dt><dd class="font-semibold {{ $r['deposit_pending'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $r['deposit_pending'] > 0 ? '₹' . number_format($r['deposit_pending']) : 'None' }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-900/60">KYC pending</dt><dd class="font-semibold {{ $r['kyc_pending'] > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $r['kyc_pending'] > 0 ? $r['kyc_pending'] . ' tenant' . ($r['kyc_pending'] > 1 ? 's' : '') : 'All done' }}</dd></div>
            </dl>

            <div class="mt-3 pt-3 border-t border-ink-900/5 flex justify-between text-xs font-bold">
                <a href="{{ route('owner.tenants.index', ['property' => $p->id]) }}" class="text-coral-600">Tenants →</a>
                <a href="{{ route('owner.rooms.index') }}" class="text-ink-900/60 hover:text-ink-900">Rooms &amp; beds →</a>
            </div>
        </div>
    @endforeach
</div>
<script>
(function () {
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
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
    @foreach([
        ['Total properties', $stats['properties'], 'bg-ink-900 text-cream'],
        ['Active', $stats['active'], 'bg-emerald-100 text-emerald-900'],
        ['Total views', number_format($stats['total_views']), 'bg-coral-50 text-coral-900'],
        ['Total leads', $stats['total_leads'], 'bg-violet-100 text-violet-900'],
    ] as [$l, $v, $c])
        <div class="p-5 rounded-2xl {{ $c }}">
            <div class="text-xs uppercase tracking-wide opacity-70">{{ $l }}</div>
            <div class="font-display font-black text-3xl mt-2">{{ $v }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-10">
    <div class="lg:col-span-3 bg-white p-6 rounded-2xl border border-ink-900/10">
        <div class="flex justify-between items-center mb-4">
            <h2 class="font-display font-bold text-xl">Your properties</h2>
            <a href="{{ route('owner.properties.create') }}" class="px-4 py-2 bg-coral-500 text-white rounded-lg font-semibold text-sm">+ List new property</a>
        </div>
        @forelse($properties as $p)
            <div class="flex items-center justify-between py-3 border-t border-ink-900/5">
                <div>
                    <div class="font-semibold">{{ $p->name }}</div>
                    <div class="text-xs text-ink-900/50">{{ $p->locality?->name }} · {{ $p->view_count }} views</div>
                </div>
                <a href="{{ route('owner.properties.edit', $p) }}" class="text-coral-600 text-sm font-semibold">Edit →</a>
            </div>
        @empty
            <p class="text-ink-900/50 text-center py-12">No properties yet. <a href="{{ route('owner.properties.create') }}" class="text-coral-600 font-semibold">Add your first one</a>.</p>
        @endforelse
    </div>

</div>

{{-- Two lists side by side. No phone number or email is ever printed here: numbers are on the Leads page, after a lead is unlocked. --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
    <div class="bg-white p-6 rounded-2xl border border-ink-900/10">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-lock-open fa-fw text-emerald-600"></i> Recent unlocked leads</h2>
            <a href="{{ route('owner.leads.index', ['tab' => 'unlocked']) }}" class="text-coral-600 text-sm font-semibold">All →</a>
        </div>
        @forelse($recentLeads as $lead)
            <a href="{{ route('owner.leads.show', $lead) }}" class="block py-2 border-t border-ink-900/5 first:border-t-0 hover:bg-ink-900/[0.02] rounded">
                <div class="font-semibold text-sm">{{ $lead->name }}</div>
                <div class="text-xs text-ink-900/50"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $lead->preferred_locality ?: ($lead->preferred_city ?: ($lead->property?->name ?? 'Location not given')) }}</div>
                <div class="text-xs text-ink-900/40 mt-1">{{ $lead->created_at->diffForHumans() }}</div>
            </a>
        @empty
            <p class="text-ink-900/50 text-sm">No unlocked leads yet. Unlock one from the Leads page and it will show here.</p>
        @endforelse
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-900/10">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-lock fa-fw text-amber-600"></i> Recent locked leads</h2>
            <a href="{{ route('owner.leads.index') }}" class="text-coral-600 text-sm font-semibold">Unlock →</a>
        </div>
        @forelse($lockedLeads as $lead)
            <a href="{{ route('owner.leads.index') }}" class="block py-2 border-t border-ink-900/5 first:border-t-0 hover:bg-ink-900/[0.02] rounded">
                <div class="font-semibold text-sm">{{ $lead->name }}</div>
                <div class="text-xs text-ink-900/50"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $lead->preferred_locality ?: ($lead->preferred_city ?: ($lead->property?->name ?? 'Location not given')) }}</div>
                <div class="text-xs text-ink-900/40 mt-1">{{ $lead->created_at->diffForHumans() }} · phone hidden until you unlock</div>
            </a>
        @empty
            <p class="text-ink-900/50 text-sm">No new leads waiting for you right now.</p>
        @endforelse
    </div>
</div>
@endsection