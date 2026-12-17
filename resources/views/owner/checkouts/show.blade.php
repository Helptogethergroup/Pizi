@extends('layouts.dashboard')
@section('title', 'Checkout · ' . ($c->tenant->name ?? 'Tenant'))
@section('content')
@php
    $rs = fn ($n) => '₹' . number_format((float) $n);
    $t = $c->tenant;
    $pill = ['settled' => 'bg-emerald-100 text-emerald-800', 'refund_pending' => 'bg-amber-100 text-amber-800', 'due_from_tenant' => 'bg-rose-100 text-rose-700'][$c->settlement] ?? 'bg-ink-900/5';
    $late = $c->settlement === 'refund_pending' && $c->refund_due_on && $c->refund_due_on->lt(today());
@endphp

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="{{ route('owner.checkouts.index') }}" class="text-coral-500 font-bold">← All checkouts</a>
        <h1 class="font-display font-black text-3xl mt-2">{{ $t->name ?? 'Tenant' }} checked out</h1>
        <p class="text-ink-900/60 mt-1">{{ $c->property?->name }}@if($c->bedLabel()) · {{ $c->bedLabel() }}@endif · left on <b>{{ $c->checkout_date->format('d M Y') }}</b>@if($c->creator) · by {{ $c->creator->name }}@endif</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('owner.checkouts.pdf', $c) }}" class="px-4 py-2.5 rounded-xl bg-ink-950 text-cream font-bold text-sm"><i class="fa-solid fa-file-pdf fa-fw"></i> Receipt PDF</a>
        @if($t)
            <a href="https://wa.me/91{{ substr(preg_replace('/\D/', '', $t->phone), -10) }}?text={{ rawurlencode('Hi ' . $t->name . ', your checkout from ' . ($c->property?->name ?? 'the PG') . ' on ' . $c->checkout_date->format('d M Y') . ': deposit ' . $rs($c->deposit_held) . ', total cut ' . $rs($c->total_charges) . '. ' . $c->netLabel() . '.' . ($c->settlement === 'refund_pending' ? ' ' . $rs($c->balance) . ' will be returned by ' . $c->refund_due_on?->format('d M Y') . '.' : '') . ($c->settlement === 'due_from_tenant' ? ' Still to pay: ' . $rs($c->balance) . '.' : '')) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm"><i class="fa-brands fa-whatsapp fa-fw"></i> Send on WhatsApp</a>
            <a href="{{ route('owner.tenants.show', $t) }}" class="px-4 py-2.5 rounded-xl bg-ink-900/5 font-bold text-sm">Tenant profile</a>
        @endif
    </div>
</div>

@if(session('success'))<div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">{{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        {{-- account --}}
        <div class="bg-white p-6 rounded-2xl border border-ink-100">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display font-bold text-lg">Final account</h2>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pill }}">{{ $c->settlementLabel() }}</span>
            </div>
            <div class="flex justify-between px-4 py-3 rounded-xl bg-emerald-50/60 border border-emerald-200 mb-2"><span class="font-semibold text-sm">Security deposit held</span><b class="text-emerald-700">{{ $rs($c->deposit_held) }}</b></div>
            <div class="divide-y divide-ink-100">
                @forelse($c->charges ?? [] as $ch)
                    <div class="flex justify-between py-2.5 text-sm"><span>{{ $ch['label'] }}</span><b>{{ $rs($ch['amount']) }}</b></div>
                @empty
                    <div class="py-2.5 text-sm text-ink-900/50">Nothing was cut.</div>
                @endforelse
            </div>
            <div class="flex justify-between border-t border-ink-200 pt-3 mt-1 text-sm"><span>Total cut</span><b>{{ $rs($c->total_charges) }}</b></div>
            <div class="flex justify-between items-center mt-3 px-4 py-3 rounded-xl font-display font-black text-lg {{ $c->isRefund() ? 'bg-emerald-50 text-emerald-700' : ((float) $c->net_amount < 0 ? 'bg-rose-50 text-rose-700' : 'bg-ink-900/5') }}">
                <span>{{ $c->isRefund() ? 'Owner returns' : ((float) $c->net_amount < 0 ? 'Tenant pays' : 'Nothing to pay') }}</span><span>{{ $rs(abs((float) $c->net_amount)) }}</span>
            </div>
            @if((float) $c->bills_settled > 0)<p class="text-xs text-ink-900/50 mt-2">{{ $rs($c->bills_settled) }} of unpaid rent bills were closed in Rent Collection with this checkout.</p>@endif
        </div>

        {{-- money moved --}}
        <div class="bg-white p-6 rounded-2xl border border-ink-100">
            <h2 class="font-display font-bold text-lg mb-3">{{ $c->isRefund() ? 'Deposit returned' : 'Paid by tenant' }}</h2>
            @forelse($c->payments ?? [] as $p)
                <div class="flex flex-wrap justify-between gap-2 py-2.5 border-b border-ink-100 text-sm">
                    <span>{{ \Carbon\Carbon::parse($p['paid_on'])->format('d M Y') }} · {{ $methods[$p['method']] ?? $p['method'] }}@if(!empty($p['reference'])) · {{ $p['reference'] }}@endif @if(!empty($p['by']) && isset($users[$p['by']]))<span class="text-ink-900/50">· {{ $users[$p['by']] }}</span>@endif</span>
                    <b>{{ $rs($p['amount']) }}</b>
                </div>
            @empty
                <p class="text-sm text-ink-900/50">Nothing yet.</p>
            @endforelse

            @if($c->settlement !== 'settled')
                <div class="mt-4 p-4 rounded-xl {{ $late ? 'bg-rose-50 border border-rose-200' : 'bg-amber-50 border border-amber-200' }}">
                    <p class="font-bold text-sm {{ $late ? 'text-rose-700' : 'text-amber-800' }}">
                        @if($c->isRefund())
                            {{ $rs($c->balance) }} still to return @if($c->refund_due_on) by {{ $c->refund_due_on->format('d M Y') }}@endif{{ $late ? ' — late' : '' }}
                        @else
                            Tenant still owes {{ $rs($c->balance) }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('owner.checkouts.pay', $c) }}" class="grid grid-cols-2 xl:grid-cols-5 gap-2 mt-3">
                        @csrf
                        <input type="number" name="amount" min="1" max="{{ (int) ceil((float) $c->balance) }}" step="1" value="{{ (int) round((float) $c->balance) }}" required class="px-3 py-2.5 rounded-lg border border-ink-200 font-bold bg-white">
                        <select name="method" class="px-3 py-2.5 rounded-lg border border-ink-200 bg-white">@foreach($methods as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
                        <input name="reference" maxlength="100" placeholder="Reference" class="px-3 py-2.5 rounded-lg border border-ink-200 bg-white">
                        <input type="date" name="paid_on" required max="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" class="px-3 py-2.5 rounded-lg border border-ink-200 bg-white">
                        <button class="col-span-2 xl:col-span-1 px-3 py-2.5 rounded-lg bg-ink-950 text-cream font-bold text-sm">{{ $c->isRefund() ? 'Save refund' : 'Save payment' }}</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- room check --}}
        <div class="bg-white p-6 rounded-2xl border border-ink-100">
            <h2 class="font-display font-bold text-lg mb-3">Room check</h2>
            <div class="space-y-1.5">
                @forelse($c->checklist ?? [] as $i)
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <i class="fa-solid {{ $i['ok'] ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-rose-500' }} fa-fw"></i>
                        <span class="font-semibold">{{ $i['label'] }}</span>
                        @if($i['note'])<span class="text-ink-900/60">— {{ $i['note'] }}</span>@endif
                    </div>
                @empty
                    <p class="text-sm text-ink-900/50">No checklist saved.</p>
                @endforelse
            </div>
            @if($c->meter_reading !== null)<p class="text-sm mt-3"><i class="fa-solid fa-bolt fa-fw text-amber-500"></i> Meter reading: <b>{{ rtrim(rtrim((string) $c->meter_reading, '0'), '.') }}</b></p>@endif
            @if(!empty($c->photos))
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                    @foreach($c->photos as $ph)
                        <a href="{{ asset('storage/' . $ph['path']) }}" target="_blank" class="block rounded-xl overflow-hidden border border-ink-100">
                            <img src="{{ asset('storage/' . $ph['path']) }}" alt="{{ $ph['caption'] ?? 'Room photo' }}" class="w-full h-28 object-cover" loading="lazy">
                            @if(!empty($ph['caption']))<div class="px-2 py-1 text-xs">{{ $ph['caption'] }}</div>@endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-5">
        <div class="bg-white p-5 rounded-2xl border border-ink-100 text-sm space-y-2">
            <h3 class="font-display font-bold mb-1">Details</h3>
            <div class="flex justify-between gap-3"><span class="text-ink-900/60">Phone</span><b>{{ $t->phone ?? '—' }}</b></div>
            <div class="flex justify-between gap-3"><span class="text-ink-900/60">Moved in</span><b>{{ $t?->move_in_date?->format('d M Y') ?? '—' }}</b></div>
            <div class="flex justify-between gap-3"><span class="text-ink-900/60">Left on</span><b>{{ $c->checkout_date->format('d M Y') }}</b></div>
            <div class="flex justify-between gap-3"><span class="text-ink-900/60">Notice given</span><b>{{ $c->notice_given_on?->format('d M Y') ?? 'No notice' }}</b></div>
            @if($c->short_notice)<div class="text-amber-700 font-semibold text-xs">Short notice</div>@endif
            @if($c->reason)<div><span class="text-ink-900/60">Reason:</span> {{ $c->reason }}</div>@endif
            @if($c->refund_days !== null)<div class="flex justify-between gap-3"><span class="text-ink-900/60">Deposit refund in</span><b>{{ $c->refund_days }} days</b></div>@endif
        </div>
        <div class="bg-white p-5 rounded-2xl border border-ink-100 text-sm">
            <h3 class="font-display font-bold mb-2">Tenant agreed</h3>
            @if($c->confirmed_by === 'otp')
                <p class="text-emerald-700 font-semibold"><i class="fa-solid fa-shield-halved fa-fw"></i> Confirmed with OTP on their phone</p>
            @else
                <p class="text-amber-700 font-semibold"><i class="fa-solid fa-triangle-exclamation fa-fw"></i> Not confirmed by the tenant</p>
                @if($c->confirm_note)<p class="text-ink-900/60 mt-1">{{ $c->confirm_note }}</p>@endif
            @endif
            <p class="text-xs text-ink-900/50 mt-1">{{ $c->confirmed_at?->format('d M Y, h:i A') }}</p>
        </div>
        @if($c->notes)<div class="bg-white p-5 rounded-2xl border border-ink-100 text-sm"><h3 class="font-display font-bold mb-2">Notes</h3>{{ $c->notes }}</div>@endif
    </div>
</div>
@endsection
