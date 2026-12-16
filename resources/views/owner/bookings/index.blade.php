@extends('layouts.dashboard')
@section('title', 'Bookings')
@section('content')
@php
    $tabs = ['upcoming' => 'Waiting to check in', 'checked_in' => 'Checked in', 'cancelled' => 'Cancelled', 'all' => 'All'];
    $link = fn (array $over = []) => route('owner.bookings.index', array_filter(array_merge(['tab' => $tab, 'property' => $propertyId, 'q' => $q], $over), fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="flex items-center justify-between mb-6 flex-wrap gap-4">
    <div>
        <h1 class="font-display font-black text-3xl">Bookings</h1>
        <p class="text-ink-900/60 mt-1">Tenants who booked a bed and will move in later. Press <b>Check in</b> on the day they come.</p>
    </div>
    <a href="{{ route('owner.bookings.create') }}" class="px-5 py-3 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold shadow-lg shadow-coral-500/30"><i class="fa-solid fa-plus fa-fw"></i> New Booking</a>
</div>

@if(session('success'))
    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">{{ $errors->first() }}</div>
@endif

{{-- four numbers --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="{{ $link(['tab' => 'upcoming']) }}" class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-sky-50 to-white hover:shadow-md transition">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-calendar-check fa-fw text-sky-600"></i> Waiting to check in</div>
        <div class="font-display font-black text-3xl mt-1">{{ $stats['upcoming'] }}</div>
    </a>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-emerald-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-calendar-week fa-fw text-emerald-600"></i> Coming in 7 days</div>
        <div class="font-display font-black text-3xl mt-1">{{ $stats['week'] }}</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-rose-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-clock fa-fw text-rose-600"></i> Check-in date passed</div>
        <div class="font-display font-black text-3xl mt-1 {{ $stats['late'] ? 'text-rose-600' : '' }}">{{ $stats['late'] }}</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-amber-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-indian-rupee-sign fa-fw text-amber-600"></i> Paid at booking</div>
        <div class="font-display font-black text-3xl mt-1">₹{{ number_format($stats['held']) }}</div>
        <div class="text-[11px] text-ink-900/50">from bookings still waiting</div>
    </div>
</div>

{{-- tabs, PG and search --}}
<div class="flex flex-wrap items-center gap-2 mb-4">
    @foreach($tabs as $key => $label)
        <a href="{{ $link(['tab' => $key]) }}" class="px-4 py-2 rounded-full text-sm font-bold {{ $tab === $key ? 'bg-ink-950 text-cream' : 'bg-white border border-ink-200 text-ink-700' }}">{{ $label }}</a>
    @endforeach
    <form method="GET" action="{{ route('owner.bookings.index') }}" class="flex flex-wrap gap-2 ml-auto">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if($properties->count() > 1)
            <select name="property" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
                <option value="">All PGs</option>
                @foreach($properties as $p)
                    <option value="{{ $p->id }}" @selected($propertyId === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        @endif
        <input name="q" value="{{ $q }}" placeholder="Search name or phone" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
        <button class="px-4 py-2 rounded-xl bg-ink-950 text-cream text-sm font-bold"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
</div>

@if($bookings->isEmpty())
    <div class="bg-white rounded-2xl border border-ink-100 p-10 text-center text-ink-900/60">
        <i class="fa-solid fa-calendar-plus text-3xl text-ink-900/30 block mb-3"></i>
        @if($tab === 'upcoming')
            No booking is waiting. When a tenant books a bed, add it with <a href="{{ route('owner.bookings.create') }}" class="text-coral-500 font-bold underline">New Booking</a>.
        @else
            Nothing here.
        @endif
    </div>
@else
    <div class="space-y-3">
        @foreach($bookings as $b)
            @php
                $days = $b->daysToCheckIn();
                $when = $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : ($days > 1 ? 'In ' . $days . ' days' : abs($days) . ' ' . (abs($days) === 1 ? 'day' : 'days') . ' late'));
                $pill = match ($b->status) {
                    'checked_in' => ['Checked in', 'bg-emerald-100 text-emerald-700'],
                    'cancelled' => ['Cancelled', 'bg-ink-100 text-ink-700'],
                    default => $days < 0 ? ['Check-in date passed', 'bg-rose-100 text-rose-700'] : ($days <= 1 ? ['Coming ' . strtolower($when), 'bg-amber-100 text-amber-700'] : ['Booked', 'bg-sky-100 text-sky-700']),
                };
            @endphp
            <div class="bg-white rounded-2xl border border-ink-100 p-4 md:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-bold text-lg">{{ $b->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $pill[1] }}">{{ $pill[0] }}</span>
                        </div>
                        <div class="text-sm text-ink-900/60 mt-0.5">
                            <i class="fa-solid fa-phone fa-fw"></i> {{ $b->phone }}
                            · <i class="fa-solid fa-house fa-fw"></i> {{ $b->property?->name }}
                            @if($b->bedLabel()) · <i class="fa-solid fa-bed fa-fw"></i> {{ $b->bedLabel() }} @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-ink-900/50">Check-in</div>
                        <div class="font-bold">{{ $b->check_in_date->format('d M Y') }}</div>
                        @if($b->status === 'booked')<div class="text-xs font-semibold {{ $days < 0 ? 'text-rose-600' : 'text-ink-900/60' }}">{{ $when }}</div>@endif
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 text-sm">
                    <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Rent</div><div class="font-bold">₹{{ number_format($b->monthly_rent ?? 0) }}/mo</div></div>
                    <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Security</div><div class="font-bold">{{ $b->security_deposit ? '₹' . number_format($b->security_deposit) : 'None' }}</div></div>
                    <div class="rounded-xl bg-emerald-50 px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Paid at booking</div><div class="font-bold text-emerald-700">₹{{ number_format($b->amount_paid) }}@if($b->payment_method) <span class="font-normal text-ink-900/60">· {{ \App\Models\Booking::METHODS[$b->payment_method] ?? $b->payment_method }}</span>@endif</div></div>
                    <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Paid for</div><div class="font-bold">{{ $b->amount_paid > 0 ? (\App\Models\Booking::PAID_FOR[$b->paid_for] ?? $b->paid_for) : '—' }}</div></div>
                </div>

                @if($b->notes)<p class="text-sm text-ink-900/70 mt-3"><i class="fa-solid fa-note-sticky fa-fw"></i> {{ $b->notes }}</p>@endif
                @if($b->status === 'cancelled')
                    <p class="text-sm text-ink-900/60 mt-3">Cancelled {{ $b->cancelled_at?->format('d M Y') }}@if($b->cancel_reason) — {{ $b->cancel_reason }}@endif @if($b->refund_amount) · Refunded ₹{{ number_format($b->refund_amount) }}@endif</p>
                @endif

                <div class="flex flex-wrap items-center gap-2 mt-4">
                    @if($b->status === 'booked')
                        <a href="{{ route('owner.bookings.check-in', $b) }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold"><i class="fa-solid fa-right-to-bracket fa-fw"></i> Check in</a>
                        <a href="{{ route('owner.bookings.edit', $b) }}" class="px-4 py-2 rounded-xl border border-ink-200 text-sm font-bold"><i class="fa-solid fa-pen fa-fw"></i> Edit</a>
                        <a href="https://wa.me/91{{ $b->phone }}?text={{ rawurlencode('Hi ' . $b->name . ', your bed at ' . ($b->property?->name ?? 'our PG') . ' is booked. Check-in date: ' . $b->check_in_date->format('d M Y') . '.') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-xl border border-emerald-300 text-emerald-700 text-sm font-bold"><i class="fa-brands fa-whatsapp fa-fw"></i> WhatsApp</a>
                        <details class="ml-auto">
                            <summary class="px-4 py-2 rounded-xl border border-rose-200 text-rose-600 text-sm font-bold cursor-pointer list-none"><i class="fa-solid fa-xmark fa-fw"></i> Cancel booking</summary>
                            <form method="POST" action="{{ route('owner.bookings.cancel', $b) }}" class="mt-2 p-3 rounded-xl border border-rose-200 bg-rose-50/50 space-y-2 w-72" onsubmit="return confirm('Cancel this booking?')">
                                @csrf
                                <input name="cancel_reason" maxlength="500" placeholder="Reason (optional)" class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm">
                                @if($b->amount_paid > 0)
                                    <input name="refund_amount" type="number" min="0" max="{{ $b->amount_paid }}" step="0.01" placeholder="Refunded ₹ (optional, up to {{ number_format($b->amount_paid) }})" class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm">
                                @endif
                                <button class="w-full px-3 py-2 rounded-lg bg-rose-600 text-white text-sm font-bold">Cancel booking</button>
                                @if($b->bed_id)<p class="text-[11px] text-ink-900/60">The kept bed becomes free again.</p>@endif
                            </form>
                        </details>
                    @elseif($b->status === 'checked_in' && $b->tenant_id)
                        <a href="{{ route('owner.tenants.overview', $b->tenant_id) }}" class="px-4 py-2 rounded-xl border border-ink-200 text-sm font-bold"><i class="fa-solid fa-user fa-fw"></i> Open tenant</a>
                        <span class="text-xs text-ink-900/50">Checked in {{ $b->checked_in_at?->format('d M Y') }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $bookings->links() }}</div>
@endif
@endsection
