@extends('layouts.dashboard')
@section('title', 'Checkouts')
@section('content')
@php
    $link = fn (array $over = []) => route('owner.checkouts.index', array_filter(array_merge(['tab' => $tab, 'property' => $propertyId, 'q' => $q], $over), fn ($v) => $v !== null && $v !== '' && $v !== 'all'));
    $rs = fn ($n) => '₹' . number_format((float) $n);
    $pill = ['settled' => 'bg-emerald-100 text-emerald-800', 'refund_pending' => 'bg-amber-100 text-amber-800', 'due_from_tenant' => 'bg-rose-100 text-rose-700'];
@endphp

<div class="flex items-center justify-between mb-6 flex-wrap gap-4">
    <div>
        <h1 class="font-display font-black text-3xl">Checkouts</h1>
        <p class="text-ink-900/60 mt-1">Every tenant who left: the room check, the final account, the deposit returned and what is still pending.</p>
    </div>
    @if($tenants->isNotEmpty())
        <button type="button" onclick="document.getElementById('startBox').classList.toggle('hidden')" class="px-5 py-3 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold shadow-lg shadow-coral-500/30"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Start a checkout</button>
    @endif
</div>

@if(session('success'))<div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">{{ session('success') }}</div>@endif
@if(session('error'))<div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold">{{ session('error') }}</div>@endif

<form id="startBox" method="GET" onsubmit="event.preventDefault(); var v = this.tenant.value; if (v) location.href = '{{ url('owner/checkouts/tenant') }}/' + v;" class="hidden mb-6 bg-white p-5 rounded-2xl border-2 border-coral-200 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-[260px]">
        <label class="text-xs font-bold uppercase text-ink-900/60">Tenant who is leaving</label>
        <select name="tenant" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            <option value="">— Choose tenant —</option>
            @foreach($tenants as $t)
                <option value="{{ $t->id }}">{{ $t->name }} · {{ $t->phone }}@if($t->room_number) · Room {{ $t->room_number }}@endif @if($t->status === 'notice_period') · on notice{{ $t->notice_date ? ', leaving ' . $t->notice_date->format('d M') : '' }}@endif</option>
            @endforeach
        </select>
    </div>
    <button class="px-5 py-3 rounded-xl bg-ink-950 text-cream font-bold">Continue</button>
</form>

<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-sky-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-right-from-bracket fa-fw text-sky-600"></i> Left this month</div>
        <div class="font-display font-black text-3xl mt-1">{{ $stats['month'] }}</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-amber-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-rotate-left fa-fw text-amber-600"></i> Deposit to return</div>
        <div class="font-display font-black text-3xl mt-1">{{ $rs($stats['refund_pending']) }}</div>
        <div class="text-[11px] text-ink-900/50">{{ $stats['refund_count'] }} tenant{{ $stats['refund_count'] === 1 ? '' : 's' }}@if($stats['refund_late']) · <span class="text-rose-600 font-bold">{{ $stats['refund_late'] }} late</span>@endif</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-rose-50 to-white col-span-2 lg:col-span-1">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-hand-holding-dollar fa-fw text-rose-600"></i> Left tenants still owe</div>
        <div class="font-display font-black text-3xl mt-1">{{ $rs($stats['owed']) }}</div>
        <div class="text-[11px] text-ink-900/50">{{ $stats['owed_count'] }} tenant{{ $stats['owed_count'] === 1 ? '' : 's' }}</div>
    </div>
</div>

<div class="flex flex-wrap items-center gap-2 mb-4">
    <a href="{{ $link(['tab' => 'all']) }}" class="px-4 py-2 rounded-full text-sm font-bold {{ $tab === 'all' ? 'bg-ink-950 text-cream' : 'bg-ink-900/5' }}">All</a>
    <a href="{{ $link(['tab' => 'pending']) }}" class="px-4 py-2 rounded-full text-sm font-bold {{ $tab === 'pending' ? 'bg-ink-950 text-cream' : 'bg-ink-900/5' }}">Money pending ({{ $stats['refund_count'] + $stats['owed_count'] }})</a>
    <form method="GET" action="{{ route('owner.checkouts.index') }}" class="flex flex-wrap gap-2 ml-auto">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if($properties->count() > 1)
            <select name="property" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
                <option value="">All PGs</option>
                @foreach($properties as $p)<option value="{{ $p->id }}" @selected($propertyId === $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        @endif
        <input name="q" value="{{ $q }}" placeholder="Search name or phone" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
        <button class="px-4 py-2 rounded-xl bg-ink-900/5 font-bold text-sm">Search</button>
    </form>
</div>

<div class="space-y-3">
    @forelse($list as $c)
        @php $late = $c->settlement === 'refund_pending' && $c->refund_due_on && $c->refund_due_on->lt(today()); @endphp
        <a href="{{ route('owner.checkouts.show', $c) }}" class="block bg-white p-4 rounded-2xl border border-ink-100 hover:border-coral-300 transition">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-display font-bold text-lg">{{ $c->tenant->name ?? 'Tenant' }}</div>
                    <div class="text-xs text-ink-900/60">{{ $c->property?->name }}@if($c->bedLabel()) · {{ $c->bedLabel() }}@endif · left {{ $c->checkout_date->format('d M Y') }}</div>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pill[$c->settlement] ?? '' }}">{{ $c->settlementLabel() }}</span>
                    <div class="text-sm font-bold mt-1">{{ $c->netLabel() }}</div>
                    @if($c->settlement !== 'settled')
                        <div class="text-xs {{ $late ? 'text-rose-600 font-bold' : 'text-ink-900/60' }}">{{ $rs($c->balance) }} pending @if($c->settlement === 'refund_pending' && $c->refund_due_on) · by {{ $c->refund_due_on->format('d M') }}@endif{{ $late ? ' · late' : '' }}</div>
                    @endif
                </div>
            </div>
        </a>
    @empty
        <div class="bg-white p-10 rounded-2xl border border-ink-100 text-center text-ink-900/60">
            <i class="fa-solid fa-right-from-bracket text-3xl text-ink-900/20"></i>
            <p class="mt-3">No checkouts yet. When a tenant leaves, press <b>Start a checkout</b> (or <b>Checkout</b> on the Notice Period page).</p>
        </div>
    @endforelse
</div>
<div class="mt-4">{{ $list->links() }}</div>
@endsection
