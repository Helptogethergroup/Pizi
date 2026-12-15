@extends('layouts.dashboard')
@section('title', 'Bed Plan: ' . $owner->name)
@section('content')

@php
    $sub = $summary['sub'];
    $wallet = $summary['wallet'];
    $running = $sub && $sub->status === 'active';
    $hasDeal = (bool) $sub;
    $unit = $summary['unit'];
    $price = $hasDeal ? $summary['price'] : null;
    $gst = $hasDeal ? $summary['gst_percent'] : 18;
    $statusLabel = !$sub ? 'No deal yet' : ['active' => 'Running', 'expired' => 'Ended (restricted)', 'disabled' => 'Switched off'][$sub->status] ?? ucfirst($sub->status);
    $statusColor = !$sub ? '#334155' : ['active' => '#047857', 'expired' => '#be123c', 'disabled' => '#b45309'][$sub->status] ?? '#334155';
@endphp

<style>
    .bp-card { border: 1px solid rgba(15, 23, 42, .06); box-shadow: 0 8px 20px -18px rgba(15, 23, 42, .4); }
    .bp-unit input { position: absolute; opacity: 0; }
    .bp-unit label { cursor: pointer; transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease; }
    .bp-unit input:checked + label { border-color: var(--c); background: var(--bg); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 18%, transparent); }
    .bp-unit input:focus-visible + label { outline: 2px solid var(--c); outline-offset: 2px; }
</style>

<a href="{{ route('admin.bed-plans.index') }}" class="text-sm text-coral-600 font-semibold">← All owners</a>
<div class="flex flex-wrap items-center gap-3 mt-2">
    <span class="w-14 h-14 rounded-2xl bg-gradient-to-br from-sky-100 to-indigo-100 text-indigo-600 inline-flex items-center justify-center font-display font-black text-2xl">{{ strtoupper(mb_substr($owner->name, 0, 1)) }}</span>
    <div>
        <h1 class="font-display font-black text-3xl leading-tight">{{ $owner->name }}</h1>
        <p class="text-ink-900/60 text-sm">{{ $owner->phone }} {{ $owner->email ? '· ' . $owner->email : '' }}</p>
    </div>
</div>

@if(session('error'))
    <div class="mt-4 bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 rounded-xl text-sm">{{ session('error') }}</div>
@endif
@if(!$enabled)
    <div class="mt-4 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm">Billing is switched OFF for everyone right now, so nothing is charged and nobody is restricted, whatever is set here.</div>
@endif

{{-- Progress: owner picked 20%, deal made 60%, first month paid 100% --}}
@include('admin.bed-plans._stepper', ['stage' => ($hasDeal && $sub->status === 'active') ? 3 : ($hasDeal && $sub->status === 'expired' ? 2 : 1), 'ownerName' => $owner->name])

{{-- Where this owner stands --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mt-6">
    <div class="bp-card rounded-2xl p-4" style="background: linear-gradient(135deg, #eef1f6, #f8f9fb)"><div class="text-[11px] font-bold uppercase tracking-wide text-ink-900/50">Deal</div><div class="font-display font-black text-xl mt-2" style="color: {{ $statusColor }}">{{ $statusLabel }}</div></div>
    <div class="bp-card rounded-2xl p-4" style="background: linear-gradient(135deg, #e3f7ee, #f6fdf9)"><div class="text-[11px] font-bold uppercase tracking-wide text-emerald-800/60">Price</div><div class="font-display font-black text-xl mt-2 text-emerald-800">{{ $hasDeal ? '₹' . rtrim(rtrim(number_format($price, 2), '0'), '.') . ' per ' . $unit : '-' }}</div></div>
    <div class="bp-card rounded-2xl p-4" style="background: linear-gradient(135deg, #e0efff, #f5faff)"><div class="text-[11px] font-bold uppercase tracking-wide text-sky-800/60">Bed Wallet</div><div class="font-display font-black text-xl mt-2 text-sky-800">₹{{ number_format((float) $wallet->balance, 2) }}</div></div>
    <div class="bp-card rounded-2xl p-4" style="background: linear-gradient(135deg, #f0e9ff, #faf7ff)"><div class="text-[11px] font-bold uppercase tracking-wide text-violet-800/60">Beds / Rooms</div><div class="font-display font-black text-xl mt-2 text-violet-800">{{ $summary['beds'] }} <span class="text-ink-900/30">/</span> {{ $summary['rooms'] }}</div></div>
    <div class="bp-card rounded-2xl p-4" style="background: linear-gradient(135deg, #fff2dc, #fffaf0)"><div class="text-[11px] font-bold uppercase tracking-wide text-amber-800/60">{{ $running ? 'Renews on' : 'Month would cost' }}</div><div class="font-display font-black text-xl mt-2 text-amber-800">{{ $running ? $sub->cycle_end?->format('d M Y') : ($hasDeal ? '₹' . number_format($summary['renewal_cost'], 2) : '-') }}</div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mt-8">
    {{-- The deal --}}
    <div class="lg:col-span-3 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-sky-50 to-indigo-50 border-b border-ink-900/5">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-handshake fa-fw text-indigo-500"></i> {{ $hasDeal ? 'Deal with ' . $owner->name : 'Make a deal with ' . $owner->name }}</h2>
            <p class="text-xs text-ink-900/60 mt-0.5">Only this owner gets this price. Other owners are not affected.</p>
        </div>
        <form method="POST" action="{{ route($hasDeal && $sub->status !== 'disabled' ? 'admin.bed-plans.owner.price' : 'admin.bed-plans.owner.activate', $owner) }}" class="p-6 space-y-5" id="dealForm">
            @csrf

            <div>
                <div class="text-sm font-bold mb-2">1. What do you charge for?</div>
                <div class="bp-unit grid grid-cols-2 gap-3 relative">
                    <div class="relative">
                        <input type="radio" name="billing_unit" id="u-bed" value="bed" @checked($unit === 'bed')>
                        <label for="u-bed" class="block p-4 rounded-2xl border-2 border-ink-900/10" style="--c:#0ea5e9; --bg:#f0f9ff">
                            <span class="w-9 h-9 rounded-xl bg-sky-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-bed"></i></span>
                            <div class="font-bold mt-2">Every bed</div>
                            <div class="text-xs text-ink-900/60">{{ $summary['beds'] }} beds now. Empty or full, each bed costs the price.</div>
                        </label>
                    </div>
                    <div class="relative">
                        <input type="radio" name="billing_unit" id="u-room" value="room" @checked($unit === 'room')>
                        <label for="u-room" class="block p-4 rounded-2xl border-2 border-ink-900/10" style="--c:#8b5cf6; --bg:#f7f3ff">
                            <span class="w-9 h-9 rounded-xl bg-violet-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-door-open"></i></span>
                            <div class="font-bold mt-2">Every room</div>
                            <div class="text-xs text-ink-900/60">{{ $summary['rooms'] }} rooms now. Beds inside a room are free.</div>
                        </label>
                    </div>
                </div>
            </div>

            <div>
                <div class="text-sm font-bold mb-2">2. Price</div>
                @if($plans->count())
                    <label class="block text-xs text-ink-900/60 mb-2">Fill from a saved price (optional)
                        <select id="tpl" class="w-full mt-1 px-3 py-2 rounded-lg border border-ink-200 text-sm bg-white">
                            <option value="">Type my own</option>
                            @foreach($plans as $p)<option value="{{ $p->id }}" data-price="{{ $p->price_per_bed }}" data-gst="{{ $p->gst_percent }}">{{ $p->name }} (₹{{ rtrim(rtrim(number_format($p->price_per_bed, 2), '0'), '.') }})</option>@endforeach
                        </select>
                    </label>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-xs font-semibold">₹ per <span class="unit-word">{{ $unit }}</span>, per month
                        <input name="price" id="price" type="number" step="0.01" min="0.01" required value="{{ old('price', $hasDeal ? $price : '') }}" placeholder="e.g. 100" class="w-full mt-1 px-3 py-2.5 rounded-xl border border-ink-200 text-base font-bold">
                    </label>
                    <label class="text-xs font-semibold">GST % (already inside the price)
                        <input name="gst_percent" type="number" step="0.01" min="0" max="40" required value="{{ old('gst_percent', $gst) }}" class="w-full mt-1 px-3 py-2.5 rounded-xl border border-ink-200 text-base">
                    </label>
                </div>
            </div>

            <div>
                <div class="text-sm font-bold mb-2">3. Note about this deal (only you see it)</div>
                <textarea name="notes" rows="2" maxlength="500" placeholder="e.g. Agreed with Atul sir on 15 Dec, first 3 months at this price" class="w-full px-3 py-2.5 rounded-xl border border-ink-200 text-sm">{{ old('notes', $sub?->notes) }}</textarea>
            </div>

            <div class="p-4 rounded-2xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-100 text-sm">
                <div class="font-bold text-amber-900"><i class="fa-solid fa-calculator fa-fw"></i> What the owner pays</div>
                <div class="mt-1 text-amber-900/80"><span id="calc-count">{{ $summary['units'] }}</span> <span class="unit-word">{{ $unit }}</span>(s) &times; ₹<span id="calc-price">{{ $hasDeal ? rtrim(rtrim(number_format($price, 2), '0'), '.') : '0' }}</span> = <b class="text-lg">₹<span id="calc-total">0</span></b> a month</div>
                <div class="text-xs text-amber-900/60 mt-1">
                    @if($hasDeal && $sub->status !== 'disabled')A new price or unit is used from the next charge. This month stays as it was paid.
                    @else The month starts now and this is charged from the Bed Wallet at once. If the wallet cannot pay, the owner is restricted until they recharge.@endif
                </div>
            </div>

            <button class="px-6 py-3 rounded-xl font-bold text-white {{ $hasDeal && $sub->status !== 'disabled' ? 'bg-ink-900 hover:bg-black' : 'bg-coral-500 hover:bg-coral-600' }}"
                @if(!$hasDeal || $sub->status === 'disabled') onclick="return confirm('Start the deal with {{ addslashes($owner->name) }}? This month is charged from the Bed Wallet now.')" @endif>
                <i class="fa-solid {{ $hasDeal && $sub->status !== 'disabled' ? 'fa-floppy-disk' : 'fa-handshake' }} fa-fw"></i> {{ $hasDeal && $sub->status !== 'disabled' ? 'Save deal' : 'Start deal and charge this month' }}
            </button>
        </form>

        @if($sub && $sub->status !== 'disabled')
            <form method="POST" action="{{ route('admin.bed-plans.owner.disable', $owner) }}" class="px-6 pb-6">
                @csrf
                <button class="text-sm text-rose-700 font-bold" onclick="return confirm('End the deal with this owner? Nothing is charged and nothing is restricted.')"><i class="fa-solid fa-ban fa-fw"></i> End the deal with this owner</button>
            </form>
        @endif
    </div>

    {{-- Wallet by hand --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-ink-900/10 overflow-hidden self-start">
        <div class="px-6 py-4 bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-ink-900/5">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-wallet fa-fw text-emerald-600"></i> Bed Wallet, by hand</h2>
        </div>
        <form method="POST" action="{{ route('admin.bed-plans.owner.adjust', $owner) }}" class="p-6 space-y-3">
            @csrf
            <div class="flex gap-4 text-sm font-semibold">
                <label class="flex items-center gap-1.5"><input type="radio" name="type" value="credit" checked> Add money</label>
                <label class="flex items-center gap-1.5"><input type="radio" name="type" value="debit"> Take money out</label>
            </div>
            <label class="block text-xs font-semibold">Amount ₹<input name="amount" type="number" step="0.01" min="0.01" required class="w-full mt-1 px-3 py-2.5 rounded-xl border border-ink-200"></label>
            <label class="block text-xs font-semibold">Reason (the owner sees it in their history)<input name="notes" required maxlength="300" class="w-full mt-1 px-3 py-2.5 rounded-xl border border-ink-200"></label>
            <button class="px-5 py-2.5 bg-ink-900 text-white rounded-xl font-bold text-sm">Update wallet</button>
            <p class="text-xs text-ink-900/50">If the deal had ended and the new balance covers this month, it starts again at once.</p>
        </form>
    </div>
</div>

{{-- History --}}
<div class="mt-8 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
    <div class="px-6 py-4 border-b border-ink-900/10 bg-gradient-to-r from-slate-50 to-gray-50"><h2 class="font-display font-bold text-lg"><i class="fa-solid fa-clock-rotate-left fa-fw text-slate-500"></i> History</h2></div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-ink-900/[0.03] text-left text-ink-900/55 text-[11px] uppercase tracking-wide"><tr><th class="px-6 py-3">When</th><th>What</th><th class="text-right">Amount</th><th class="text-right pr-6">Balance after</th></tr></thead>
        <tbody>
        @forelse($transactions as $tx)
            <tr class="border-t border-ink-900/5">
                <td class="px-6 py-3">{{ $tx->created_at->format('d M Y, h:i A') }}</td>
                <td class="text-xs"><div class="font-semibold">{{ \App\Models\BedWalletTransaction::sourceLabel($tx->source) }}</div>@if($tx->notes)<div class="text-ink-900/50">{{ $tx->notes }}</div>@endif</td>
                <td class="text-right font-bold {{ $tx->type === 'credit' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $tx->type === 'credit' ? '+' : '−' }}₹{{ number_format((float) $tx->amount, 2) }}</td>
                <td class="text-right pr-6">₹{{ number_format((float) $tx->balance_after, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-6 py-10 text-center text-ink-900/50">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="p-4">{{ $transactions->links() }}</div>
</div>

<script>
(function () {
    var beds = {{ (int) $summary['beds'] }}, rooms = {{ (int) $summary['rooms'] }};
    var price = document.getElementById('price'), tpl = document.getElementById('tpl');
    function unit() { return document.querySelector('input[name=billing_unit]:checked').value; }
    function calc() {
        var u = unit(), n = u === 'room' ? rooms : beds, p = parseFloat(price.value) || 0;
        document.querySelectorAll('.unit-word').forEach(function (e) { e.textContent = u; });
        document.getElementById('calc-count').textContent = n;
        document.getElementById('calc-price').textContent = p.toLocaleString('en-IN', { maximumFractionDigits: 2 });
        document.getElementById('calc-total').textContent = (n * p).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    document.querySelectorAll('input[name=billing_unit]').forEach(function (r) { r.addEventListener('change', calc); });
    price.addEventListener('input', calc);
    if (tpl) tpl.addEventListener('change', function () {
        var o = tpl.options[tpl.selectedIndex]; if (!o.value) return;
        price.value = o.dataset.price; document.querySelector('input[name=gst_percent]').value = o.dataset.gst; calc();
    });
    calc();
})();
</script>

@endsection
