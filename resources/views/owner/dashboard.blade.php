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

{{-- Stat cards: soft colours, big readable numbers --}}
<style>
    .pz-stat { position: relative; overflow: hidden; border: 1px solid rgba(15, 23, 42, .06); box-shadow: 0 8px 20px -16px rgba(15, 23, 42, .35); transition: transform .2s ease; color: #0f1b2d; }
    .pz-stat:hover { transform: translateY(-2px); }
    .pz-stat .pz-mark { position: absolute; right: -.6rem; bottom: -1.1rem; font-size: 5.2rem; opacity: .10; color: var(--pz-c); transform: rotate(-12deg); }
    .pz-stat .pz-ico { width: 2.1rem; height: 2.1rem; border-radius: .75rem; display: inline-flex; align-items: center; justify-content: center; color: #fff; background: var(--pz-c); font-size: .85rem; }
    .pz-stat-1 { background: linear-gradient(135deg, #eaf1ff, #f6f9ff); --pz-c: #3b6fd8; }
    .pz-stat-2 { background: linear-gradient(135deg, #e3f7ee, #f3fcf8); --pz-c: #12a06f; }
    .pz-stat-3 { background: linear-gradient(135deg, #fff0e3, #fff9f3); --pz-c: #f07a2a; }
    .pz-stat-4 { background: linear-gradient(135deg, #f0e9ff, #faf7ff); --pz-c: #8157e8; }
    .pz-ring-bg { stroke: rgba(18, 160, 111, .18); } .pz-ring { stroke: #12a06f; transition: stroke-dashoffset 1.2s cubic-bezier(.2,.7,.2,1) .2s; }
    @media (prefers-reduced-motion: reduce) { .pz-stat:hover { transform: none; } .pz-ring { transition: none; } }
</style>
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
    @foreach([
        ['Total properties', $stats['properties'], 'pz-stat-1', 'fa-building', 'listed by you'],
        ['Active', $stats['active'], 'pz-stat-2', 'fa-circle-check', 'live on the website'],
        ['Total views', number_format($stats['total_views']), 'pz-stat-3', 'fa-eye', 'people looked at your PGs'],
        ['Total leads', $stats['total_leads'], 'pz-stat-4', 'fa-bullseye', 'enquiries received'],
    ] as [$l, $v, $c, $ic, $sub])
        <div class="pz-stat {{ $c }} p-4 rounded-2xl">
            <i class="fa-solid {{ $ic }} pz-mark"></i>
            <div class="relative flex items-center gap-2.5">
                <span class="pz-ico"><i class="fa-solid {{ $ic }}"></i></span>
                <span class="text-xs font-bold uppercase tracking-wide text-ink-900/65">{{ $l }}</span>
            </div>
            <div class="relative flex items-end justify-between mt-3">
                <div>
                    <div class="font-display font-black text-3xl leading-none">{{ $v }}</div>
                    <div class="text-[11px] text-ink-900/60 mt-1.5">{{ $sub }}</div>
                </div>
                @if($c === 'pz-stat-2' && $stats['properties'] > 0)
                    @php $pct = (int) round($stats['active'] * 100 / $stats['properties']); @endphp
                    <div class="relative w-12 h-12 shrink-0" title="{{ $pct }}% of your PGs are live">
                        <svg viewBox="0 0 36 36" class="w-12 h-12 -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke-width="4" class="pz-ring-bg"/><circle cx="18" cy="18" r="15" fill="none" stroke-width="4" stroke-linecap="round" class="pz-ring" stroke-dasharray="94.25" stroke-dashoffset="94.25" data-offset="{{ round(94.25 * (1 - $pct / 100), 2) }}"/></svg>
                        <span class="absolute inset-0 flex items-center justify-center text-[10px] font-black text-emerald-700">{{ $pct }}%</span>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
<script>requestAnimationFrame(function () { document.querySelectorAll('.pz-ring').forEach(function (c) { c.style.strokeDashoffset = c.dataset.offset; }); });</script>
{{-- Quick actions: the jobs an owner does every day, one tap away --}}
<style>
    .pz-qa { transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease; }
    .pz-qa:hover { transform: translateY(-2px); box-shadow: 0 8px 18px -12px rgba(15, 23, 42, .35); }
    .pz-qa .pz-qi { width: 1.65rem; height: 1.65rem; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; font-size: .72rem; color: #fff; }
    @media (prefers-reduced-motion: reduce) { .pz-qa:hover { transform: none; } }
</style>
@php
    $u = auth()->user();
    $qa = [
        ['tenants', route('owner.tenants.create'), 'Add tenant', 'fa-user-plus', '#f0627a', '#fff1f3'],
        ['tenants', route('owner.bookings.create'), 'New booking', 'fa-calendar-plus', '#0ea5e9', '#ecf8ff'],
        ['rent', route('owner.rent.index', ['status' => 'unpaid']), 'Collect rent', 'fa-indian-rupee-sign', '#10a37f', '#ecfaf5'],
        ['rooms', route('owner.rooms.index'), 'Rooms & beds', 'fa-bed', '#3b82f6', '#eef5ff'],
        ['tenants', route('owner.notices.index'), 'Send notice', 'fa-bullhorn', '#f59e0b', '#fff7e6'],
        ['complaints', route('owner.complaints.index'), 'Complaints', 'fa-screwdriver-wrench', '#ef6a5b', '#fff0ee'],
        ['leads', route('owner.leads.index'), 'Leads', 'fa-bullseye', '#8b5cf6', '#f4f0ff'],
    ];
@endphp
<div class="mt-6 flex flex-wrap gap-2.5">
    @foreach($qa as [$feat, $href, $label, $icon, $c, $bg])
        @if($u->hasFeature($feat))
            <a href="{{ $href }}" class="pz-qa inline-flex items-center gap-2 pl-2 pr-4 py-2 rounded-full text-sm font-bold text-ink-900 border" style="background: {{ $bg }}; border-color: {{ $c }}33"><span class="pz-qi" style="background: {{ $c }}"><i class="fa-solid {{ $icon }}"></i></span> {{ $label }}</a>
        @endif
    @endforeach
</div>

{{-- Today: what needs the owner now --}}
@php
    $nothing = $todo['checkins']->isEmpty() && $todo['rent_count'] === 0 && $todo['notice']->isEmpty() && $todo['lockin']->isEmpty() && $todo['kyc'] === 0 && $todo['police'] === 0 && $todo['complaints'] === 0 && $todo['leads'] === 0;
    $needs = ($todo['checkins']->isNotEmpty() ? 1 : 0) + ($todo['rent_count'] > 0 ? 1 : 0) + ($todo['notice']->isNotEmpty() ? 1 : 0) + ($todo['lockin']->isNotEmpty() ? 1 : 0) + ($todo['kyc'] > 0 ? 1 : 0) + ($todo['police'] > 0 ? 1 : 0) + ($todo['complaints'] > 0 ? 1 : 0) + ($todo['leads'] > 0 ? 1 : 0);
@endphp
<div class="mt-6 rounded-2xl border border-ink-900/10 bg-white overflow-hidden">
    <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-sky-50 to-indigo-50 border-b border-ink-900/5">
        <h2 class="font-display font-bold text-xl text-ink-900"><span class="inline-flex w-8 h-8 mr-1 rounded-lg bg-indigo-500 text-white text-sm items-center justify-center align-middle"><i class="fa-solid fa-list-check"></i></span> What needs you today</h2>
        <span class="text-sm font-semibold text-ink-900/65">{{ $nothing ? 'You are all caught up' : $needs . ' ' . ($needs === 1 ? 'thing' : 'things') . ' to look at' }}</span>
    </div>
    @if($nothing)
        <p class="p-8 text-center text-ink-900/60"><i class="fa-solid fa-circle-check text-emerald-500 text-2xl block mb-2"></i> Nothing is waiting. Rent is up to date and no tenant needs anything.</p>
    @else
    <div class="p-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
        @if($todo['checkins']->isNotEmpty())
            <div class="rounded-xl border border-sky-200 bg-sky-50/40 p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-bold text-sky-700"><i class="fa-solid fa-calendar-check fa-fw"></i> Check-ins coming</div>
                    <a href="{{ route('owner.bookings.index') }}" class="text-xs font-bold text-sky-700 underline">All bookings</a>
                </div>
                <div class="space-y-1.5">
                    @foreach($todo['checkins'] as $bk)
                        @php $d = $bk->daysToCheckIn(); @endphp
                        <div class="flex items-center gap-3 bg-white rounded-lg border border-ink-900/10 px-3 py-2">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold truncate">{{ $bk->name }}</div>
                                <div class="text-[11px] text-ink-900/50 truncate">{{ $bk->property?->name }} · {{ $d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : ($d > 1 ? 'in ' . $d . ' days' : abs($d) . ' ' . (abs($d) === 1 ? 'day' : 'days') . ' late')) }}</div>
                            </div>
                            <a href="{{ route('owner.bookings.check-in', $bk) }}" class="shrink-0 px-2.5 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-600 text-white text-xs font-bold"><i class="fa-solid fa-right-to-bracket fa-fw"></i> Check in</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        @if($todo['rent_count'] > 0)
            <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-bold text-rose-700"><i class="fa-solid fa-indian-rupee-sign fa-fw"></i> Rent to collect</div>
                    <a href="{{ route('owner.rent.index', ['status' => 'unpaid']) }}" class="text-xs font-bold text-rose-700 underline">See all {{ $todo['rent_count'] }}</a>
                </div>
                <div class="text-2xl font-display font-black text-rose-700">₹{{ number_format($todo['rent_total']) }} <span class="text-sm font-semibold text-rose-700/70">from {{ $todo['rent_count'] }} {{ $todo['rent_count'] === 1 ? 'bill' : 'bills' }} past the due date</span></div>
                <div class="mt-3 space-y-1.5">
                    @foreach($todo['rent'] as $b)
                        @php $late = (int) $b->due_date->diffInDays(now()->startOfDay()); @endphp
                        <div class="flex items-center gap-3 bg-white rounded-lg border border-ink-900/10 px-3 py-2">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold truncate">{{ $b->tenant->name }}</div>
                                <div class="text-[11px] text-ink-900/50 truncate">{{ $b->property?->name }} · {{ $late === 0 ? 'due today' : $late . ' ' . ($late === 1 ? 'day' : 'days') . ' late' }}</div>
                            </div>
                            <div class="text-sm font-bold text-rose-600">₹{{ number_format($b->due_amount) }}</div>
                            <button type="button" data-bill="{{ $b->id }}" class="pz-remind shrink-0 px-2.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold"><i class="fa-brands fa-whatsapp fa-fw"></i> Remind</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($todo['notice']->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-bold text-amber-700"><i class="fa-solid fa-door-open fa-fw"></i> Tenants on notice</div>
                    <a href="{{ route('owner.tenants.index', ['status' => 'notice_period']) }}" class="text-xs font-bold text-amber-700 underline">See all</a>
                </div>
                <div class="space-y-1.5">
                    @foreach($todo['notice'] as $t)
                        <a href="{{ route('owner.tenants.show', $t) }}" class="flex items-center gap-3 bg-white rounded-lg border border-ink-900/10 px-3 py-2 hover:border-amber-300">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold truncate">{{ $t->name }}</div>
                                <div class="text-[11px] text-ink-900/50 truncate">{{ $t->property?->name }}@if($t->room_number) · Room {{ $t->room_number }}@endif</div>
                            </div>
                            <div class="text-xs font-bold text-amber-700 text-right">@if($t->last_day)Leaves {{ $t->last_day->format('d M') }}@else Notice given @endif</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($todo['lockin']->isNotEmpty())
            <div class="rounded-xl border border-sky-200 bg-sky-50/40 p-4">
                <div class="font-bold text-sky-700 mb-2"><i class="fa-solid fa-lock fa-fw"></i> Lock-in ending in 30 days</div>
                <div class="space-y-1.5">
                    @foreach($todo['lockin'] as $t)
                        @php $left = (int) now()->startOfDay()->diffInDays($t->lock_end); @endphp
                        <a href="{{ route('owner.tenants.show', $t) }}" class="flex items-center gap-3 bg-white rounded-lg border border-ink-900/10 px-3 py-2 hover:border-sky-300">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold truncate">{{ $t->name }}</div>
                                <div class="text-[11px] text-ink-900/50 truncate">{{ $t->property?->name }} · ends {{ $t->lock_end->format('d M Y') }}</div>
                            </div>
                            <div class="text-xs font-bold text-sky-700">{{ $left === 0 ? 'Today' : $left . ' ' . ($left === 1 ? 'day' : 'days') }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($todo['kyc'] > 0 || $todo['police'] > 0 || $todo['complaints'] > 0 || $todo['leads'] > 0)
            <div class="rounded-xl border border-ink-900/10 p-4">
                <div class="font-bold text-ink-800 mb-2"><i class="fa-solid fa-clipboard-check fa-fw"></i> Still pending</div>
                <div class="space-y-1.5">
                    @if($todo['kyc'] > 0)
                        <a href="{{ route('owner.tenants.index', ['kyc' => 'pending']) }}" class="flex items-center justify-between bg-ink-900/[0.03] hover:bg-ink-900/[0.06] rounded-lg px-3 py-2 text-sm"><span><i class="fa-solid fa-id-card fa-fw text-violet-600"></i> KYC not approved</span><b>{{ $todo['kyc'] }} {{ $todo['kyc'] === 1 ? 'tenant' : 'tenants' }}</b></a>
                    @endif
                    @if($todo['police'] > 0)
                        <a href="{{ route('owner.tenants.index') }}" class="flex items-center justify-between bg-ink-900/[0.03] hover:bg-ink-900/[0.06] rounded-lg px-3 py-2 text-sm"><span><i class="fa-solid fa-shield-halved fa-fw text-sky-600"></i> Police verification pending</span><b>{{ $todo['police'] }} {{ $todo['police'] === 1 ? 'tenant' : 'tenants' }}</b></a>
                    @endif
                    @if($todo['complaints'] > 0)
                        <a href="{{ route('owner.complaints.index') }}" class="flex items-center justify-between bg-ink-900/[0.03] hover:bg-ink-900/[0.06] rounded-lg px-3 py-2 text-sm"><span><i class="fa-solid fa-screwdriver-wrench fa-fw text-rose-600"></i> Open complaints</span><b>{{ $todo['complaints'] }}</b></a>
                    @endif
                    @if($todo['leads'] > 0)
                        <a href="{{ route('owner.leads.index') }}" class="flex items-center justify-between bg-ink-900/[0.03] hover:bg-ink-900/[0.06] rounded-lg px-3 py-2 text-sm"><span><i class="fa-solid fa-bullseye fa-fw text-amber-600"></i> New leads waiting to unlock</span><b>{{ $todo['leads'] }}{{ $todo['leads'] >= 10 ? '+' : '' }}</b></a>
                    @endif
                </div>
            </div>
        @endif
    </div>
    @endif
</div>
<script>
// "Remind" on a late bill: the same WhatsApp reminder as on the Rent page (a wa.me link opens when WhatsApp is not set up)
document.querySelectorAll('.pz-remind').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        var label = btn.innerHTML;
        btn.disabled = true; btn.textContent = 'Sending…';
        try {
            var res = await fetch('/owner/rent/' + btn.dataset.bill + '/reminder', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } });
            var data = await res.json();
            if (data.ok) { btn.innerHTML = '<i class="fa-solid fa-check fa-fw"></i> Sent'; setTimeout(function () { btn.disabled = false; btn.innerHTML = label; }, 4000); return; }
            if (data.wa_link) { window.open(data.wa_link, '_blank'); } else { alert(data.message || 'Could not send the reminder.'); }
        } catch (e) { alert('Could not send the reminder. Check your connection.'); }
        btn.disabled = false; btn.innerHTML = label;
    });
});
</script>
@if(($pgReports ?? collect())->isNotEmpty())
<style>
    @keyframes pzUp { from { opacity: 0; transform: translateY(14px) } to { opacity: 1; transform: none } }
    @keyframes pzPgFlow { 0% { background-position: 0% 50% } 50% { background-position: 100% 50% } 100% { background-position: 0% 50% } }
    .pz-card { opacity: 0; animation: pzUp .55s cubic-bezier(.2,.7,.2,1) forwards; transition: transform .2s ease, box-shadow .2s ease; }
    .pz-card:hover { transform: translateY(-3px); }
    .pz-pg { background-size: 220% 220%; animation: pzUp .55s cubic-bezier(.2,.7,.2,1) forwards, pzPgFlow 10s ease-in-out infinite; border: 1px solid rgba(15, 23, 42, .08); border-top: 4px solid var(--pz-acc); box-shadow: 0 10px 24px -18px rgba(15, 23, 42, .35); color: #0f1b2d; }
    .pz-pg-0 { background-image: linear-gradient(125deg, #e0ecff, #eef4ff, #d6f0f7, #e0ecff); --pz-acc: #2563eb; }
    .pz-pg-1 { background-image: linear-gradient(125deg, #dcf5e8, #eefaf3, #d3f3ee, #dcf5e8); --pz-acc: #059669; }
    .pz-pg-2 { background-image: linear-gradient(125deg, #ffe6dc, #fff3ee, #ffe0ee, #ffe6dc); --pz-acc: #ea580c; }
    .pz-pg-3 { background-image: linear-gradient(125deg, #ebe3ff, #f5f1ff, #dfe9ff, #ebe3ff); --pz-acc: #7c3aed; }
    .pz-pg-4 { background-image: linear-gradient(125deg, #d9f0fb, #edf8fd, #d4f5ee, #d9f0fb); --pz-acc: #0284c7; }
    .pz-pg-5 { background-image: linear-gradient(125deg, #ffe1e7, #fff0f3, #fdf0d5, #ffe1e7); --pz-acc: #e11d48; }
    .pz-tile { display: block; transition: transform .15s ease, background-color .15s ease; }
    .pz-tile:hover { transform: scale(1.05); background-color: #fff; }
    .pz-row { transition: background-color .15s ease; }
    .pz-row:hover { background-color: rgba(255,255,255,.75); }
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
        <div class="pz-card pz-pg pz-pg-{{ $loop->index % 6 }} {{ $loop->index >= 6 ? 'hidden pz-more' : '' }} rounded-2xl p-4" style="animation-delay: {{ ($loop->index % 6) * 90 }}ms, 0s">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-display font-bold truncate">{{ $p->name }}</div>
                    <div class="text-xs text-ink-900/75 truncate"><i class="fa-solid fa-location-dot fa-fw"></i> {{ $p->locality?->name ?? 'Location not given' }}</div>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/80 text-ink-900/70" style="color: {{ $p->is_active ? '#047857' : '#64748b' }}">{{ $p->is_active ? 'Live' : 'Hidden' }}</span>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <a href="{{ $rooms }}" class="pz-tile rounded-xl bg-white/70 py-2 shadow-sm" title="All beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['beds'] }}">{{ $r['beds'] }}</div><div class="text-[10px] uppercase tracking-wide text-ink-900/75 mt-1">Beds</div></a>
                <a href="{{ $rooms }}&beds=occupied" class="pz-tile rounded-xl bg-white/70 py-2 shadow-sm" title="Filled beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['filled'] }}">{{ $r['filled'] }}</div><div class="text-[10px] uppercase tracking-wide text-ink-900/75 mt-1">Filled</div></a>
                <a href="{{ $rooms }}&beds=vacant" class="pz-tile rounded-xl bg-white/70 py-2 shadow-sm" title="Vacant beds of {{ $p->name }}"><div class="font-display font-black text-xl leading-none" data-count="{{ $r['vacant'] }}">{{ $r['vacant'] }}</div><div class="text-[10px] uppercase tracking-wide text-ink-900/75 mt-1">Vacant</div></a>
            </div>

            <div class="mt-3">
                <div class="flex justify-between text-[11px] text-ink-900/85 mb-1"><span>Occupancy</span><span class="font-bold">{{ $occ }}%</span></div>
                <div class="h-2 rounded-full bg-white/80 overflow-hidden"><div class="pz-bar h-full rounded-full" style="background: var(--pz-acc)" data-width="{{ $occ }}"></div></div>
            </div>

            <dl class="mt-3 space-y-0.5 text-xs">
                <a href="{{ $tenantsUrl }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-ink-900/85">Tenants</dt><dd class="font-semibold text-ink-900">{{ $r['tenants'] }}@if($r['on_notice']) <span class="text-rose-600">· {{ $r['on_notice'] }} on notice</span>@endif</dd></a>
                <a href="{{ route('owner.rent.index', ['property_id' => $p->id, 'status' => 'unpaid']) }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-ink-900/85">Rent pending</dt><dd class="font-semibold {{ $r['rent_pending'] > 0 ? 'text-rose-600' : '' }}">@if($r['rent_pending'] > 0)₹{{ number_format($r['rent_pending']) }} <span class="font-normal text-ink-900/50">({{ $r['rent_tenants'] }})</span>@else All clear <i class="fa-solid fa-check"></i>@endif</dd></a>
                <a href="{{ $tenantsUrl }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-ink-900/85">Deposit pending</dt><dd class="font-semibold {{ $r['deposit_pending'] > 0 ? 'text-rose-600' : '' }}">{{ $r['deposit_pending'] > 0 ? '₹' . number_format($r['deposit_pending']) : 'None' }}</dd></a>
                <a href="{{ route('owner.tenants.index', ['property' => $p->id, 'kyc' => 'pending']) }}" class="pz-row flex justify-between rounded-lg px-1.5 py-1"><dt class="text-ink-900/85">KYC pending</dt><dd class="font-semibold {{ $r['kyc_pending'] > 0 ? 'text-rose-600' : '' }}">{{ $r['kyc_pending'] > 0 ? $r['kyc_pending'] . ' tenant' . ($r['kyc_pending'] > 1 ? 's' : '') : 'All done' }}</dd></a>
            </dl>

            <div class="mt-3 pt-3 border-t border-ink-900/10 flex justify-between text-xs font-bold">
                <a href="{{ $tenantsUrl }}" class="hover:underline" style="color: var(--pz-acc)">Tenants →</a>
                <a href="{{ $rooms }}" class="hover:underline" style="color: var(--pz-acc)">Rooms &amp; beds →</a>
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