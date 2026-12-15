@extends('layouts.dashboard')
@section('title', 'Rent Collection')
@section('content')
@php
    $inr = fn ($n) => '₹' . number_format((float) $n);
    $today = now()->startOfDay();
    $currentStatus = request('status', '');
    $url = fn (array $q) => request()->fullUrlWithQuery($q + ['page' => null]);
    $methodNames = ['cash' => 'Cash', 'upi' => 'UPI', 'razorpay' => 'Online', 'bank_transfer' => 'Bank', 'phonepe' => 'PhonePe', 'paytm' => 'Paytm', 'cheque' => 'Cheque', 'other' => 'Other'];
@endphp

<style>
    .pz-rc { transition: transform .15s ease, box-shadow .15s ease; }
    a.pz-rc:hover { transform: translateY(-2px); box-shadow: 0 10px 22px -16px rgba(15, 23, 42, .4); }
    .pz-bill { transition: box-shadow .15s ease, border-color .15s ease; }
    .pz-bill:hover { border-color: rgba(15, 23, 42, .2); box-shadow: 0 8px 20px -16px rgba(15, 23, 42, .4); }
    @media (prefers-reduced-motion: reduce) { a.pz-rc:hover { transform: none; } }
</style>

<div class="flex items-start justify-between gap-4 flex-wrap">
    <div>
        <h1 class="font-display font-black text-3xl">Rent Collection</h1>
        <p class="text-ink-900/60 mt-1">Who owes how much, for which month, month by month.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('owner.rent.create') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-coral-500 hover:bg-coral-600"><i class="fa-solid fa-plus fa-fw"></i> New bill</a>
        <button type="button" onclick="document.getElementById('genAllModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl text-sm font-bold bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100"><i class="fa-solid fa-bolt fa-fw"></i> Make this month's bills</button>
        <a href="{{ route('owner.rent.collected') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100"><i class="fa-solid fa-hand-holding-dollar fa-fw"></i> Add collected rent</a>
    </div>
</div>

{{-- The four numbers --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
    <div class="pz-rc rounded-2xl p-4 border border-emerald-100" style="background: linear-gradient(135deg, #e3f7ee, #f6fdf9)">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-emerald-800/80"><span class="w-8 h-8 rounded-xl bg-emerald-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-circle-check"></i></span> Received in {{ now()->format('F') }}</div>
        <div class="font-display font-black text-3xl mt-3 text-emerald-800">{{ $inr($stats['collected_month']) }}</div>
        <div class="text-xs text-emerald-900/60 mt-1">money that came in this month</div>
    </div>
    <a href="{{ $url(['status' => 'unpaid']) }}" class="pz-rc block rounded-2xl p-4 border border-amber-100" style="background: linear-gradient(135deg, #fff2dc, #fffaf0)">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-amber-800/80"><span class="w-8 h-8 rounded-xl bg-amber-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-hourglass-half"></i></span> Still to collect</div>
        <div class="font-display font-black text-3xl mt-3 text-amber-800">{{ $inr($stats['to_collect']) }}</div>
        <div class="text-xs text-amber-900/60 mt-1">{{ $stats['to_collect_bills'] }} {{ $stats['to_collect_bills'] === 1 ? 'bill' : 'bills' }} not fully paid</div>
    </a>
    <a href="{{ $url(['status' => 'overdue']) }}" class="pz-rc block rounded-2xl p-4 border border-rose-100" style="background: linear-gradient(135deg, #ffe4e8, #fff6f7)">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-rose-800/80"><span class="w-8 h-8 rounded-xl bg-rose-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation"></i></span> Past the due date</div>
        <div class="font-display font-black text-3xl mt-3 text-rose-700">{{ $inr($stats['late']) }}</div>
        <div class="text-xs text-rose-900/60 mt-1">{{ $stats['late_bills'] }} late {{ $stats['late_bills'] === 1 ? 'bill' : 'bills' }}</div>
    </a>
    <div class="pz-rc rounded-2xl p-4 border border-sky-100" style="background: linear-gradient(135deg, #e0efff, #f5faff)">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-sky-800/80"><span class="w-8 h-8 rounded-xl bg-sky-500 text-white inline-flex items-center justify-center"><i class="fa-solid fa-receipt"></i></span> {{ now()->format('F') }} bills paid</div>
        <div class="font-display font-black text-3xl mt-3 text-sky-800">{{ $stats['month_paid'] }} <span class="text-lg font-bold text-sky-800/60">of {{ $stats['month_bills'] }}</span></div>
        <div class="h-1.5 rounded-full bg-sky-200/70 mt-2 overflow-hidden"><div class="h-full rounded-full bg-sky-500" style="width: {{ $stats['month_bills'] ? round($stats['month_paid'] * 100 / $stats['month_bills']) : 0 }}%"></div></div>
    </div>
</div>

{{-- Show me --}}
@php
    $tabs = [
        '' => ['All bills', $tabCounts['all'], 'fa-list'],
        'unpaid' => ['Not paid yet', $tabCounts['unpaid'], 'fa-hourglass-half'],
        'overdue' => ['Past due date', $tabCounts['overdue'], 'fa-triangle-exclamation'],
        'partial' => ['Part paid', $tabCounts['partial'], 'fa-circle-half-stroke'],
        'paid' => ['Paid', $tabCounts['paid'], 'fa-circle-check'],
    ];
@endphp
<div class="mt-6 flex gap-2 overflow-x-auto pb-1">
    @foreach($tabs as $value => [$label, $count, $icon])
        <a href="{{ $url(['status' => $value ?: null]) }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold border transition {{ $currentStatus === $value ? 'bg-ink-900 text-white border-ink-900' : 'bg-white text-ink-700 border-ink-900/10 hover:border-ink-900/30' }}">
            <i class="fa-solid {{ $icon }} fa-fw text-xs"></i> {{ $label }} <span class="text-xs px-1.5 py-0.5 rounded-full {{ $currentStatus === $value ? 'bg-white/20' : 'bg-ink-900/5' }}">{{ $count }}</span>
        </a>
    @endforeach
</div>

<form method="GET" class="mt-3 bg-white p-3 rounded-2xl border border-ink-900/10 flex gap-2 flex-wrap items-center">
    <input type="hidden" name="status" value="{{ request('status') }}">
    @if($propertyOptions->count() > 1)
        <select name="property_id" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl border border-ink-200 text-sm font-semibold">
            <option value="">All PGs</option>
            @foreach($propertyOptions as $opt)
                <option value="{{ $opt->id }}" @selected($propertyId === $opt->id)>{{ $opt->name }} ({{ $opt->count }})</option>
            @endforeach
        </select>
    @endif
    <div class="relative flex-1 min-w-[200px]">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-ink-900/40"></i>
        <input name="q" value="{{ request('q') }}" placeholder="Search tenant name or phone" class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-ink-200 text-sm">
    </div>
    <input name="month" type="month" value="{{ request('month') }}" title="Show one month" class="px-4 py-2.5 rounded-xl border border-ink-200 text-sm">
    <select name="payment_method" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl border border-ink-200 text-sm">
        <option value="">Any payment type</option>
        <option value="cash" @selected(request('payment_method') === 'cash')>Cash</option>
        <option value="upi" @selected(request('payment_method') === 'upi')>UPI</option>
        <option value="razorpay" @selected(request('payment_method') === 'razorpay')>Online</option>
    </select>
    <button class="px-5 py-2.5 bg-ink-900 text-white rounded-xl text-sm font-bold">Apply</button>
    @if(request()->hasAny(['q', 'month', 'payment_method', 'property_id']) && (request('q') || request('month') || request('payment_method') || request('property_id')))
        <a href="{{ route('owner.rent.index', ['status' => request('status') ?: null]) }}" class="text-sm font-semibold text-ink-900/60 hover:text-ink-900 underline">Clear</a>
    @endif
</form>

@if($bills->isEmpty())
    <div class="mt-6 bg-white p-12 rounded-2xl border border-ink-900/10 text-center">
        <i class="fa-solid fa-sack-dollar text-4xl text-ink-900/20 block mb-3"></i>
        <p class="text-ink-900/60 mb-4">{{ request()->hasAny(['status', 'q', 'month', 'payment_method', 'property_id']) ? 'No bills match this view.' : 'No rent bills yet.' }}</p>
        <a href="{{ route('owner.rent.create') }}" class="inline-block px-5 py-3 bg-coral-500 text-white rounded-xl font-bold">+ Create first bill</a>
    </div>
@else
    @foreach($bills->getCollection()->groupBy('month') as $monthKey => $group)
        @php
            $monthDue = $group->where('status', '!=', 'paid')->sum('due_amount');
            $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $monthKey)->format('F Y');
        @endphp
        <div class="mt-7 mb-2 flex items-center justify-between gap-2 px-1">
            <h2 class="font-display font-bold text-lg"><i class="fa-regular fa-calendar fa-fw text-ink-900/40"></i> Rent for {{ $monthLabel }}</h2>
            <div class="text-xs font-semibold text-ink-900/60">{{ $group->count() }} {{ $group->count() === 1 ? 'bill' : 'bills' }} · @if($monthDue > 0)<span class="text-rose-600">{{ $inr($monthDue) }} still due</span>@else<span class="text-emerald-600">all paid</span>@endif</div>
        </div>
        <div class="space-y-2.5">
            @foreach($group as $bill)
                @php
                    $t = $bill->tenant;
                    $paid = $bill->status === 'paid' || $bill->due_amount <= 0;
                    $daysLate = (!$paid && $bill->due_date->lt($today)) ? (int) $bill->due_date->diffInDays($today) : 0;
                    $daysLeft = (!$paid && !$daysLate) ? (int) $today->diffInDays($bill->due_date, false) : 0;
                    if ($paid) { $tone = 'emerald'; $pill = 'Paid'; $icon = 'fa-circle-check'; }
                    elseif ($daysLate > 0) { $tone = 'rose'; $pill = $daysLate . ($daysLate === 1 ? ' day late' : ' days late'); $icon = 'fa-triangle-exclamation'; }
                    elseif ($bill->status === 'partial') { $tone = 'sky'; $pill = 'Part paid'; $icon = 'fa-circle-half-stroke'; }
                    else { $tone = 'amber'; $pill = $daysLeft === 0 ? 'Due today' : 'Due in ' . $daysLeft . ($daysLeft === 1 ? ' day' : ' days'); $icon = 'fa-hourglass-half'; }
                    $pct = $bill->total_amount > 0 ? min(100, round($bill->paid_amount * 100 / $bill->total_amount)) : 0;
                    $last = $bill->payments->first();
                @endphp
                <div class="pz-bill bg-white rounded-2xl border border-ink-900/10 p-4">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                        {{-- Who --}}
                        <div class="flex items-center gap-3 min-w-0 flex-1 basis-64">
                            <div class="shrink-0 w-11 h-11 rounded-full inline-flex items-center justify-center font-display font-black text-lg bg-{{ $tone }}-100 text-{{ $tone }}-700">{{ strtoupper(mb_substr($t->name ?? '?', 0, 1)) }}</div>
                            <div class="min-w-0">
                                <div class="font-bold truncate">{{ $t->name }}</div>
                                <div class="text-xs text-ink-900/65 truncate"><i class="fa-solid fa-building fa-fw"></i> {{ $bill->property?->name ?? 'PG' }}@if($t->room_number) · Room {{ $t->room_number }}@if($t->bed_number), Bed {{ $t->bed_number }}@endif @endif</div>
                                <div class="text-xs text-ink-900/50"><i class="fa-solid fa-mobile-screen fa-fw"></i> {{ $t->phone }}</div>
                            </div>
                        </div>

                        {{-- How much --}}
                        <div class="w-64 shrink-0">
                            <div class="flex justify-between text-xs text-ink-900/60"><span>Bill <b class="text-ink-900 text-sm">{{ $inr($bill->total_amount) }}</b></span><span>Paid <b class="text-emerald-700 text-sm">{{ $inr($bill->paid_amount) }}</b></span><span>Due <b class="{{ $paid ? 'text-ink-900/40' : 'text-rose-600' }} text-sm">{{ $inr($bill->due_amount) }}</b></span></div>
                            <div class="h-2 rounded-full bg-ink-900/10 mt-1.5 overflow-hidden"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div></div>
                            <div class="text-[11px] text-ink-900/50 mt-1">
                                @if($paid && $last) Paid on {{ $last->paid_at->format('d M Y') }} ({{ $methodNames[$last->payment_method] ?? 'Other' }})
                                @else Due date {{ $bill->due_date->format('d M Y') }} @endif
                            </div>
                        </div>

                        {{-- Status and actions --}}
                        <div class="flex items-center gap-2 flex-wrap ml-auto">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-{{ $tone }}-100 text-{{ $tone }}-700"><i class="fa-solid {{ $icon }}"></i> {{ $pill }}</span>
                            @if(!$paid)
                                <a href="{{ route('owner.rent.show', $bill) }}" class="px-3.5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold"><i class="fa-solid fa-sack-dollar fa-fw"></i> Record payment</a>
                                <button type="button" onclick="sendReminder({{ $bill->id }})" id="wa-btn-{{ $bill->id }}" title="Send a WhatsApp reminder to {{ $t->name }}" class="px-3.5 py-2 bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 rounded-xl text-xs font-bold"><i class="fa-brands fa-whatsapp fa-fw"></i> Remind</button>
                            @else
                                <a href="{{ route('owner.rent.show', $bill) }}" class="px-3.5 py-2 bg-white border border-ink-900/15 text-ink-700 hover:bg-cream rounded-xl text-xs font-bold"><i class="fa-solid fa-receipt fa-fw"></i> Receipt</a>
                            @endif
                        </div>
                    </div>

                    @if($bill->payments->count() && !$paid)
                        <div class="mt-3 pt-3 border-t border-ink-900/5 flex flex-wrap gap-1.5 text-[11px] text-ink-900/65">
                            <span class="font-semibold">Payments so far:</span>
                            @foreach($bill->payments->take(3) as $p)
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-800">{{ $inr($p->amount) }} · {{ $methodNames[$p->payment_method] ?? 'Other' }} · {{ $p->paid_at->format('d M') }}</span>
                            @endforeach
                            @if($bill->payments->count() > 3)<span>+{{ $bill->payments->count() - 3 }} more</span>@endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    <div class="mt-5">{{ $bills->links() }}</div>
@endif

{{-- Make bills for a month --}}
<div id="genAllModal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 max-w-md w-full">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-bold text-xl"><i class="fa-solid fa-bolt fa-fw text-sky-600"></i> Make bills for a month</h2>
            <button type="button" onclick="document.getElementById('genAllModal').classList.add('hidden')" class="text-2xl leading-none">×</button>
        </div>
        <p class="text-sm text-ink-700 mb-4">Makes one rent bill for every active tenant, using each tenant's monthly rent. Tenants who already have a bill for that month are skipped.</p>
        <form method="POST" action="{{ route('owner.rent.generateAll') }}">
            @csrf
            <label class="text-xs font-bold uppercase text-ink-500">Month *</label>
            <input name="month" type="month" required value="{{ now()->format('Y-m') }}" class="w-full mt-1 mb-3 px-4 py-2.5 rounded-lg border border-ink-200">
            <label class="text-xs font-bold uppercase text-ink-500">Due date *</label>
            <input name="due_date" type="date" required value="{{ now()->day(5)->format('Y-m-d') }}" class="w-full mt-1 mb-4 px-4 py-2.5 rounded-lg border border-ink-200">
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-5 py-2.5 bg-coral-500 text-white rounded-lg font-bold">Make bills</button>
                <button type="button" onclick="document.getElementById('genAllModal').classList.add('hidden')" class="px-5 py-2.5 border border-ink-200 rounded-lg font-bold">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
async function sendReminder(billId) {
    const btn = document.getElementById('wa-btn-' + billId);
    const label = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Sending…';
    try {
        const res = await fetch('/owner/rent/' + billId + '/reminder', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (data.ok) {
            btn.innerHTML = '<i class="fa-solid fa-check fa-fw"></i> Sent';
            setTimeout(() => { btn.disabled = false; btn.innerHTML = label; }, 4000);
            return;
        }
        if (data.wa_link) { window.open(data.wa_link, '_blank'); } else { alert(data.message ?? 'Could not send the reminder.'); }
    } catch (e) {
        alert('Network error. Try again.');
    }
    btn.disabled = false;
    btn.innerHTML = label;
}
</script>

@endsection
