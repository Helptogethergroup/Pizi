@extends('layouts.dashboard')
@section('title', 'Bed Plan')
@section('content')

<style>
    .bp-card { border: 1px solid rgba(15, 23, 42, .06); box-shadow: 0 8px 20px -18px rgba(15, 23, 42, .4); }
    .bp-step { background: linear-gradient(135deg, #f4f1ff, #f9f8ff); }
    details.bp-box > summary { list-style: none; cursor: pointer; }
    details.bp-box > summary::-webkit-details-marker { display: none; }
    details.bp-box[open] .bp-chev { transform: rotate(180deg); }
</style>

<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="font-display font-black text-3xl">Bed Plan</h1>
        <p class="text-ink-900/60 text-sm mt-1 max-w-2xl">A separate deal with each owner. For every owner you decide what to charge for (every bed or every room), the price, and when it starts. Nothing is switched on for everyone.</p>
    </div>
    {{-- Emergency switch, kept small --}}
    <form method="POST" action="{{ route('admin.bed-plans.settings') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl border {{ $enabled ? 'bg-emerald-50 border-emerald-200' : 'bg-rose-50 border-rose-200' }}">
        @csrf
        <div>
            <div class="text-sm font-bold {{ $enabled ? 'text-emerald-800' : 'text-rose-800' }}"><i class="fa-solid fa-power-off fa-fw"></i> Billing is {{ $enabled ? 'ON' : 'OFF' }}</div>
            <div class="text-[11px] text-ink-900/60">{{ $enabled ? 'Owners with a deal are charged.' : 'Nobody is charged or restricted.' }}</div>
        </div>
        <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
        <button class="px-3.5 py-2 rounded-xl text-xs font-bold text-white {{ $enabled ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}"
                onclick="return confirm('{{ $enabled ? 'Switch billing OFF for every owner? Nobody will be charged or restricted until you switch it on again.' : 'Switch billing ON?' }}')">{{ $enabled ? 'Switch off' : 'Switch on' }}</button>
    </form>
</div>

@if(session('error'))
    <div class="mt-4 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl text-sm">{{ session('error') }}</div>
@endif

{{-- Make a deal: progress + owner picker --}}
@include('admin.bed-plans._stepper', ['stage' => 0])
<div class="mt-3 p-4 rounded-2xl bp-card flex flex-wrap items-center gap-3" style="background: linear-gradient(135deg, #f4f1ff, #fbfaff)">
    <span class="w-9 h-9 rounded-full bg-white border-2 border-violet-500 text-violet-600 inline-flex items-center justify-center"><i class="fa-solid fa-user-check"></i></span>
    <label class="font-bold text-sm" for="pickOwner">Step 1. Pick an owner</label>
    <select id="pickOwner" class="flex-1 min-w-[220px] px-3 py-2.5 rounded-xl border border-ink-200 text-sm bg-white" onchange="if(this.value) location.href=this.value">
        <option value="">Choose from the list...</option>
        @foreach($pickOwners as $po)<option value="{{ route('admin.bed-plans.owner', $po->id) }}">{{ $po->name }}{{ $po->phone ? ' · ' . $po->phone : '' }}</option>@endforeach
    </select>
</div>

{{-- Numbers: the owner cards open the list below, the money cards follow the period --}}
@php $plabel = strtolower($periods[$period]); @endphp
<div class="flex flex-wrap items-center justify-between gap-2 mt-6">
    <div class="text-xs text-ink-900/50">Click any card to see the owners behind it.</div>
    <form method="GET" class="flex items-center gap-2 text-xs">
        <input type="hidden" name="q" value="{{ $search }}"><input type="hidden" name="status" value="{{ $status }}">
        <label for="period" class="font-semibold text-ink-900/60">Money cards show</label>
        <select id="period" name="period" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-ink-200 bg-white text-sm font-semibold">
            @foreach($periods as $k => $label)<option value="{{ $k }}" @selected($period === (string) $k)>{{ $label }}</option>@endforeach
        </select>
    </form>
</div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-3">
    @foreach([
        ['Owners with a deal', $stats['active'], 'fa-handshake', '#e3f7ee', '#f6fdf9', '#047857', 'active', null],
        ['Ended (restricted)', $stats['expired'], 'fa-triangle-exclamation', '#ffe4e8', '#fff6f7', '#be123c', 'expired', null],
        ['No deal yet', $stats['not_on_plan'], 'fa-user-clock', '#eef1f6', '#f8f9fb', '#334155', 'none', null],
        ['Deal switched off', $stats['disabled'], 'fa-pause', '#fff2dc', '#fffaf0', '#b45309', 'disabled', null],
        ['Money in wallets', '₹' . number_format($stats['wallet_total'], 2), 'fa-wallet', '#e0efff', '#f5faff', '#1d4ed8', null, 'wallet'],
        ['Top-ups, ' . $plabel, '₹' . number_format($stats['topups_30d'], 2), 'fa-circle-arrow-up', '#f0e9ff', '#faf7ff', '#6d28d9', null, 'topups'],
        ['Billed, ' . $plabel, '₹' . number_format($stats['billed_30d'], 2), 'fa-receipt', '#dff6f9', '#f3fcfd', '#0e7490', null, 'billed'],
    ] as [$label, $value, $ic, $c1, $c2, $tc, $filter, $vk])
        @php
            $href = $filter ? route('admin.bed-plans.index', ['status' => $filter, 'period' => $period]) . '#owners' : ($vk ? route('admin.bed-plans.index', ['view' => $vk, 'period' => $period]) . '#money' : null);
            $on = ($filter && $status === $filter && !$view) || ($vk && $view === $vk);
        @endphp
        <a @if($href) href="{{ $href }}" @endif class="bp-card rounded-2xl p-4 block {{ $href ? 'transition hover:-translate-y-0.5 hover:shadow-md' : '' }} {{ $on ? 'ring-2' : '' }}" style="background: linear-gradient(135deg, {{ $c1 }}, {{ $c2 }}); {{ $on ? '--tw-ring-color:' . $tc : '' }}">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide" style="color: {{ $tc }}cc"><i class="fa-solid {{ $ic }} fa-fw"></i> {{ $label }}</div>
            <div class="font-display font-black text-2xl mt-2" style="color: {{ $tc }}">{{ $value }}</div>
            @if($href)<div class="text-[11px] mt-1 font-semibold" style="color: {{ $tc }}99">{{ $on ? 'Showing below' : ($vk ? 'See which owners' : 'See these owners') }} →</div>@endif
        </a>
    @endforeach
</div>
@if($view && $money !== null)
    @php
        $vt = ['wallet' => ['Who has money in the Bed Wallet', 'Balance', '#1d4ed8', 'from-sky-50 to-blue-50'], 'topups' => ['Who topped up, ' . $plabel, 'Topped up', '#6d28d9', 'from-violet-50 to-purple-50'], 'billed' => ['Who was billed, ' . $plabel, 'Billed', '#0e7490', 'from-cyan-50 to-teal-50']][$view];
    @endphp
    <div id="money" class="mt-4 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between bg-gradient-to-r {{ $vt[3] }}">
            <div>
                <div class="font-display font-bold text-lg" style="color: {{ $vt[2] }}">{{ $vt[0] }}</div>
                <div class="text-xs text-ink-900/60">{{ $money->count() }} owner(s), total ₹{{ number_format((float) $money->sum('amount'), 2) }}</div>
            </div>
            <a href="{{ route('admin.bed-plans.index', ['period' => $period]) }}" class="text-xs font-bold text-ink-900/60 hover:text-ink-900"><i class="fa-solid fa-xmark"></i> Close</a>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead class="bg-ink-900/[0.03] text-left text-ink-900/55 text-[11px] uppercase tracking-wide"><tr><th class="px-5 py-3">Owner</th><th class="text-right">{{ $vt[1] }}</th>@if($view !== 'wallet')<th class="text-right">Times</th><th class="text-right">Last on</th>@endif<th class="text-right pr-5"></th></tr></thead>
            <tbody>
            @forelse($money as $m)
                <tr class="border-t border-ink-900/5 hover:bg-ink-900/[0.02]">
                    <td class="px-5 py-3"><div class="font-semibold">{{ $m->name }}</div><div class="text-xs text-ink-900/50">{{ $m->phone }}</div></td>
                    <td class="text-right font-bold" style="color: {{ $vt[2] }}">₹{{ number_format((float) $m->amount, 2) }}</td>
                    @if($view !== 'wallet')<td class="text-right text-ink-900/70">{{ $m->entries }}</td><td class="text-right text-xs">{{ \Illuminate\Support\Carbon::parse($m->last_at)->format('d M Y') }}</td>@endif
                    <td class="text-right pr-5"><a href="{{ route('admin.bed-plans.owner', $m->id) }}" class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold bg-white border border-ink-900/15 hover:bg-cream">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-ink-900/50">Nobody yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endif
{{-- Owners and their deals --}}
<div id="owners" class="mt-8 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
    <div class="p-5 border-b border-ink-900/10 flex flex-wrap items-center gap-3 bg-gradient-to-r from-sky-50 to-indigo-50">
        <h2 class="font-display font-bold text-xl flex-1"><i class="fa-solid fa-people-group fa-fw text-indigo-500"></i> Owners and their deals</h2>
        <form method="GET" class="flex flex-wrap gap-2"><input type="hidden" name="period" value="{{ $period }}">
            <input name="q" value="{{ $search }}" placeholder="Name, phone or email" class="px-3 py-2 rounded-xl border border-ink-200 text-sm bg-white">
            <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-ink-200 text-sm bg-white">
                <option value="">All owners</option>
                <option value="none" @selected($status === 'none')>No deal yet</option>
                <option value="active" @selected($status === 'active')>Deal running</option>
                <option value="expired" @selected($status === 'expired')>Ended (restricted)</option>
                <option value="disabled" @selected($status === 'disabled')>Deal switched off</option>
            </select>
            <button class="px-4 py-2 bg-ink-900 text-white rounded-xl text-sm font-bold">Search</button>
        </form>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm min-w-[860px]">
        <thead class="bg-ink-900/[0.03] text-left text-ink-900/55 text-[11px] uppercase tracking-wide">
            <tr><th class="px-5 py-3">Owner</th><th>Deal</th><th>Status</th><th class="text-right">Beds / Rooms</th><th class="text-right">Bed Wallet</th><th>Renews on</th><th class="text-right pr-5"></th></tr>
        </thead>
        <tbody>
        @forelse($owners as $o)
            @php
                $price = $o->custom_price_per_bed ?? $o->plan_price;
                $unit = $o->billing_unit === 'room' ? 'room' : 'bed';
            @endphp
            <tr class="border-t border-ink-900/5 hover:bg-ink-900/[0.02]">
                <td class="px-5 py-3"><div class="font-semibold">{{ $o->name }}</div><div class="text-xs text-ink-900/50">{{ $o->phone ?: $o->email }}</div></td>
                <td>
                    @if($o->plan_status && $price !== null)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold {{ $unit === 'room' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}"><i class="fa-solid {{ $unit === 'room' ? 'fa-door-open' : 'fa-bed' }}"></i> ₹{{ rtrim(rtrim(number_format((float) $price, 2), '0'), '.') }} per {{ $unit }}</span>
                    @else<span class="text-xs text-ink-900/40">No deal</span>@endif
                </td>
                <td>
                    @if(!$o->plan_status)<span class="px-2 py-1 rounded-full text-xs bg-ink-900/5 text-ink-900/60 font-semibold">No deal yet</span>
                    @elseif($o->plan_status === 'active')<span class="px-2 py-1 rounded-full text-xs bg-emerald-100 text-emerald-700 font-semibold">Running</span>
                    @elseif($o->plan_status === 'expired')<span class="px-2 py-1 rounded-full text-xs bg-rose-100 text-rose-700 font-semibold">Ended</span>
                    @else<span class="px-2 py-1 rounded-full text-xs bg-amber-100 text-amber-700 font-semibold">Switched off</span>@endif
                </td>
                <td class="text-right text-ink-900/70">{{ $o->bed_count }} / {{ $o->room_count }}</td>
                <td class="text-right font-semibold">₹{{ number_format((float) $o->wallet_balance, 2) }}</td>
                <td class="text-xs">{{ $o->cycle_end && $o->plan_status === 'active' ? \Illuminate\Support\Carbon::parse($o->cycle_end)->format('d M Y') : '-' }}</td>
                <td class="text-right pr-5">
                    <a href="{{ route('admin.bed-plans.owner', $o->id) }}" class="inline-block px-3.5 py-1.5 rounded-lg text-xs font-bold {{ $o->plan_status ? 'bg-white border border-ink-900/15 text-ink-800 hover:bg-cream' : 'bg-coral-500 text-white hover:bg-coral-600' }}">{{ $o->plan_status ? 'Manage' : 'Make a deal' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-6 py-10 text-center text-ink-900/50">No owners found.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="p-4">{{ $owners->links() }}</div>
</div>

{{-- Optional helpers, closed by default --}}
<details class="bp-box mt-6 bg-white rounded-2xl border border-ink-900/10">
    <summary class="px-5 py-4 flex items-center justify-between">
        <span class="font-display font-bold text-lg"><i class="fa-solid fa-tags fa-fw text-amber-500"></i> Saved prices <span class="text-xs font-normal text-ink-900/50">(optional, only a shortcut to fill the price when you make a deal)</span></span>
        <i class="fa-solid fa-chevron-down bp-chev transition text-ink-900/40"></i>
    </summary>
    <div class="px-5 pb-5">
        <div class="space-y-3">
            @foreach($plans as $plan)
                <form method="POST" action="{{ route('admin.bed-plans.plans.update', $plan) }}" class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end p-3 rounded-xl border border-ink-900/10 {{ $plan->is_active ? '' : 'opacity-60' }}">
                    @csrf @method('PATCH')
                    <label class="col-span-2 md:col-span-3 text-xs">Name<input name="name" value="{{ $plan->name }}" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="md:col-span-2 text-xs">₹ price<input name="price_per_bed" type="number" step="0.01" min="0" value="{{ $plan->price_per_bed }}" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="md:col-span-2 text-xs">GST %<input name="gst_percent" type="number" step="0.01" min="0" max="40" value="{{ $plan->gst_percent }}" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="col-span-2 md:col-span-3 text-xs">Note<input name="description" value="{{ $plan->description }}" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <div class="col-span-2 md:col-span-1 text-xs pb-2"><label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)> Active</label></div>
                    <button class="col-span-2 md:col-span-1 px-4 py-2 bg-ink-900 text-white rounded-lg text-sm font-bold">Save</button>
                </form>
            @endforeach
        </div>
        <form method="POST" action="{{ route('admin.bed-plans.plans.store') }}" class="mt-3 grid grid-cols-2 md:grid-cols-12 gap-2 items-end p-3 rounded-xl bg-cream/50 border border-dashed border-ink-900/20">
            @csrf
            <label class="col-span-2 md:col-span-3 text-xs">New saved price<input name="name" required placeholder="e.g. Standard" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="md:col-span-2 text-xs">₹ price<input name="price_per_bed" type="number" step="0.01" min="0" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="md:col-span-2 text-xs">GST %<input name="gst_percent" type="number" step="0.01" min="0" max="40" value="18" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="col-span-2 md:col-span-4 text-xs">Note<input name="description" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <button class="md:col-span-1 px-4 py-2 bg-coral-500 text-white rounded-lg text-sm font-bold">Add</button>
        </form>
    </div>
</details>

<details class="bp-box mt-4 bg-white rounded-2xl border border-ink-900/10">
    <summary class="px-5 py-4 flex items-center justify-between">
        <span class="font-display font-bold text-lg"><i class="fa-solid fa-circle-plus fa-fw text-emerald-500"></i> Top-up packages <span class="text-xs font-normal text-ink-900/50">(what owners can buy to fill the Bed Wallet)</span></span>
        <i class="fa-solid fa-chevron-down bp-chev transition text-ink-900/40"></i>
    </summary>
    <div class="px-5 pb-5">
        <p class="text-xs text-ink-900/50">They pay the amount and get the amount plus the bonus.</p>
        <div class="mt-3 space-y-3">
            @foreach($packages as $p)
                <form method="POST" action="{{ route('admin.bed-plans.packages.update', $p) }}" class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end p-3 rounded-xl border border-ink-900/10 {{ $p->is_active ? '' : 'opacity-60' }}">
                    @csrf @method('PATCH')
                    <label class="col-span-2 md:col-span-3 text-xs">Name<input name="name" value="{{ $p->name }}" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="md:col-span-2 text-xs">Owner pays ₹<input name="amount_inr" type="number" min="1" value="{{ $p->amount_inr }}" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="md:col-span-2 text-xs">Bonus ₹<input name="bonus_inr" type="number" min="0" value="{{ $p->bonus_inr }}" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <label class="md:col-span-2 text-xs">Order<input name="display_order" type="number" min="0" value="{{ $p->display_order }}" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200"></label>
                    <div class="md:col-span-2 text-xs pb-2"><label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Active</label></div>
                    <button class="md:col-span-1 px-4 py-2 bg-ink-900 text-white rounded-lg text-sm font-bold">Save</button>
                </form>
            @endforeach
        </div>
        <form method="POST" action="{{ route('admin.bed-plans.packages.store') }}" class="mt-3 grid grid-cols-2 md:grid-cols-12 gap-2 items-end p-3 rounded-xl bg-cream/50 border border-dashed border-ink-900/20">
            @csrf
            <label class="col-span-2 md:col-span-3 text-xs">New package name<input name="name" required placeholder="e.g. Top-up 5000" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="md:col-span-2 text-xs">Owner pays ₹<input name="amount_inr" type="number" min="1" required class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="md:col-span-2 text-xs">Bonus ₹<input name="bonus_inr" type="number" min="0" value="0" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <label class="md:col-span-2 text-xs">Order<input name="display_order" type="number" min="0" value="0" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 bg-white"></label>
            <div class="md:col-span-2"></div>
            <button class="md:col-span-1 px-4 py-2 bg-coral-500 text-white rounded-lg text-sm font-bold">Add</button>
        </form>
    </div>
</details>

@endsection
