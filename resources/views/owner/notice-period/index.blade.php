@extends('layouts.dashboard')
@section('title', 'Notice Period')
@section('content')
@php
    $link = fn (array $over = []) => route('owner.notice-period.index', array_filter(array_merge(['tab' => $tab, 'property' => $propertyId, 'q' => $q], $over), fn ($v) => $v !== null && $v !== '' && $v !== 'leaving'));
    $rs = fn ($n) => '₹' . number_format((float) $n);
@endphp

<div class="flex items-center justify-between mb-6 flex-wrap gap-4">
    <div>
        <h1 class="font-display font-black text-3xl">Notice Period</h1>
        <p class="text-ink-900/60 mt-1">Who is leaving and when, what to settle before they go, and the notice period agreed with every tenant.</p>
    </div>
    @if($activeTenants->isNotEmpty())
        <button type="button" onclick="document.getElementById('giveNotice').classList.toggle('hidden')" class="px-5 py-3 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold shadow-lg shadow-coral-500/30"><i class="fa-solid fa-door-open fa-fw"></i> Put a tenant on notice</button>
    @endif
</div>

@if(session('success'))<div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">{{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

{{-- the tenant told the owner in person: record the notice here --}}
<form id="giveNotice" method="POST" action="{{ route('owner.notice-period.store') }}" class="{{ $errors->hasAny(['tenant_id', 'notice_given_on', 'notice_date']) ? '' : 'hidden' }} mb-6 bg-white p-5 rounded-2xl border-2 border-coral-200 grid grid-cols-1 md:grid-cols-4 gap-4">
    @csrf
    <div class="md:col-span-4 text-sm text-ink-900/70">The tenant told you they are leaving? Record it here. (Tenants can also give notice themselves from the Pizi app.)</div>
    <div class="md:col-span-2">
        <label class="text-xs font-bold uppercase text-ink-900/60">Tenant <span class="text-rose-500">*</span></label>
        <select name="tenant_id" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            <option value="">— Choose tenant —</option>
            @foreach($activeTenants as $t)
                <option value="{{ $t->id }}" @selected((int) old('tenant_id') === $t->id)>{{ $t->name }} · {{ $t->phone }}@if($t->room_number) · Room {{ $t->room_number }}@endif @if($t->noticePeriodLabel()) · notice {{ $t->noticePeriodLabel() }}@endif</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="text-xs font-bold uppercase text-ink-900/60">Notice given on <span class="text-rose-500">*</span></label>
        <input type="date" name="notice_given_on" required max="{{ date('Y-m-d') }}" value="{{ old('notice_given_on', date('Y-m-d')) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
    </div>
    <div>
        <label class="text-xs font-bold uppercase text-ink-900/60">Leaving on <span class="text-rose-500">*</span></label>
        <input type="date" name="notice_date" required value="{{ old('notice_date', now()->addDays(30)->format('Y-m-d')) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
    </div>
    <div class="md:col-span-3">
        <label class="text-xs font-bold uppercase text-ink-900/60">Reason</label>
        <input name="notice_reason" maxlength="500" value="{{ old('notice_reason') }}" placeholder="Optional, e.g. job change, going home" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
    </div>
    <div class="flex items-end"><button class="w-full px-4 py-3 rounded-xl bg-ink-950 text-cream font-bold">Save notice</button></div>
</form>

{{-- numbers --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-amber-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-door-open fa-fw text-amber-600"></i> On notice</div>
        <div class="font-display font-black text-3xl mt-1">{{ $stats['on_notice'] }}</div>
        @if($stats['no_date'])<div class="text-[11px] text-rose-600 font-semibold">{{ $stats['no_date'] }} without a leaving date</div>@endif
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-rose-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-calendar-week fa-fw text-rose-600"></i> Leaving in 7 days</div>
        <div class="font-display font-black text-3xl mt-1">{{ $stats['week'] }}</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-ink-900/[0.04] to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-clock fa-fw"></i> Date passed, not moved out</div>
        <div class="font-display font-black text-3xl mt-1 {{ $stats['passed'] ? 'text-rose-600' : '' }}">{{ $stats['passed'] }}</div>
        <div class="text-[11px] text-ink-900/50">mark them Moved out</div>
    </div>
    <div class="rounded-2xl border border-ink-900/10 p-4 bg-gradient-to-br from-emerald-50 to-white">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/60"><i class="fa-solid fa-indian-rupee-sign fa-fw text-emerald-600"></i> Deposit to return</div>
        <div class="font-display font-black text-3xl mt-1">{{ $rs($stats['deposit']) }}</div>
        <div class="text-[11px] text-ink-900/50">to tenants on notice (before dues)</div>
    </div>
</div>

{{-- tabs and filters --}}
<div class="flex flex-wrap items-center gap-2 mb-4">
    <a href="{{ $link(['tab' => 'leaving']) }}" class="px-4 py-2 rounded-full text-sm font-bold {{ $tab === 'leaving' ? 'bg-ink-950 text-cream' : 'bg-white border border-ink-200 text-ink-700' }}">Leaving ({{ $stats['on_notice'] }})</a>
    <a href="{{ $link(['tab' => 'terms']) }}" class="px-4 py-2 rounded-full text-sm font-bold {{ $tab === 'terms' ? 'bg-ink-950 text-cream' : 'bg-white border border-ink-200 text-ink-700' }}">Notice period of every tenant ({{ $termStats['active'] }})</a>
    <form method="GET" action="{{ route('owner.notice-period.index') }}" class="flex flex-wrap gap-2 ml-auto">
        @if($tab === 'terms')<input type="hidden" name="tab" value="terms">@endif
        @if($properties->count() > 1)
            <select name="property" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
                <option value="">All PGs</option>
                @foreach($properties as $p)<option value="{{ $p->id }}" @selected($propertyId === $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        @endif
        <input name="q" value="{{ $q }}" placeholder="Search name or phone" class="px-3 py-2 rounded-xl border border-ink-200 text-sm">
        <button class="px-4 py-2 rounded-xl bg-ink-950 text-cream text-sm font-bold"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
</div>

@if($tab === 'leaving')
    @if($leaving->isEmpty())
        <div class="bg-white rounded-2xl border border-ink-100 p-10 text-center text-ink-900/60">
            <i class="fa-solid fa-house-circle-check text-3xl text-emerald-500 block mb-3"></i>
            No tenant is on notice. Everyone is staying.
        </div>
    @else
        <div class="space-y-3">
            @foreach($leaving as $t)
                @php
                    $d = $t->days_left;
                    $pill = $d === null ? ['No leaving date', 'bg-rose-100 text-rose-700']
                        : ($d < 0 ? [abs($d) . ' ' . (abs($d) === 1 ? 'day' : 'days') . ' past leaving date', 'bg-rose-100 text-rose-700']
                        : ($d === 0 ? ['Leaving today', 'bg-rose-100 text-rose-700']
                        : ($d <= 7 ? [$d . ' ' . ($d === 1 ? 'day' : 'days') . ' left', 'bg-amber-100 text-amber-700'] : [$d . ' days left', 'bg-sky-100 text-sky-700'])));
                    $pg = $t->property?->name ?? 'the PG';
                    $msg = 'Hi ' . $t->name . ', this is from ' . $pg . '. '
                        . ($t->notice_date ? 'Your notice period ends on ' . $t->notice_date->format('d M Y') . ($d !== null && $d >= 0 ? ' (' . ($d === 0 ? 'today' : $d . ' ' . ($d === 1 ? 'day' : 'days') . ' left') . ')' : '') . '. ' : 'Please tell us the date you are leaving. ')
                        . ($t->rent_due > 0 ? 'Please clear the pending amount of Rs ' . number_format($t->rent_due) . ' before leaving. ' : '')
                        . ($t->forfeits ? 'As you are leaving before your lock-in ends on ' . $t->lock_end->format('d M Y') . ', the security deposit is not refundable as agreed. '
                            : ($t->deposit_held > 0 ? 'Your security deposit of Rs ' . number_format($t->deposit_held) . ' will be returned after the room check and settling dues. ' : ''))
                        . 'Please hand over the keys on your last day. Thank you!';
                @endphp
                <div class="bg-white rounded-2xl border {{ $d !== null && $d <= 7 ? 'border-amber-200' : 'border-ink-100' }} p-4 md:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('owner.tenants.overview', $t) }}" class="font-display font-bold text-lg hover:underline">{{ $t->name }}</a>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $pill[1] }}">{{ $pill[0] }}</span>
                                @if($t->short_notice)<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700" title="Agreed notice: {{ $t->noticePeriodLabel() }}">Short notice: {{ $t->notice_days_given }} of {{ (int) $t->notice_period_days }} days</span>@endif
                                @if($t->forfeits)<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Leaving before lock-in</span>@endif
                            </div>
                            <div class="text-sm text-ink-900/60 mt-0.5">
                                <i class="fa-solid fa-phone fa-fw"></i> {{ $t->phone }} · <i class="fa-solid fa-house fa-fw"></i> {{ $pg }}
                                @if($t->room_number) · <i class="fa-solid fa-bed fa-fw"></i> Room {{ $t->room_number }}{{ $t->bed_number ? ' / ' . $t->bed_number : '' }}@endif
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-ink-900/50">Leaving on</div>
                            <div class="font-bold">{{ $t->notice_date?->format('d M Y') ?? '—' }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-4 text-sm">
                        <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Notice given</div><div class="font-bold">{{ $t->notice_given_on?->format('d M Y') ?? '—' }}</div></div>
                        <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Agreed notice</div><div class="font-bold">{{ $t->noticePeriodLabel() ?? 'Not set' }}</div></div>
                        <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Lock-in</div><div class="font-bold">{{ $t->lock_end ? ($t->lock_end->isPast() ? 'Over' : 'Ends ' . $t->lock_end->format('d M Y')) : 'None' }}</div></div>
                        <div class="rounded-xl {{ $t->rent_due > 0 ? 'bg-rose-50' : 'bg-emerald-50' }} px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Rent / bills due</div><div class="font-bold {{ $t->rent_due > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $t->rent_due > 0 ? $rs($t->rent_due) : 'Nothing due' }}</div></div>
                        <div class="rounded-xl bg-ink-900/[0.03] px-3 py-2"><div class="text-[11px] uppercase text-ink-900/50 font-bold">Deposit</div><div class="font-bold {{ $t->forfeits ? 'text-amber-700' : '' }}">{{ $t->deposit_held > 0 ? $rs($t->deposit_held) . ($t->forfeits ? ' · not returned' : ' to return') : 'None' }}</div></div>
                    </div>
                    @if($t->notice_reason)<p class="text-sm text-ink-900/70 mt-3"><i class="fa-solid fa-comment fa-fw"></i> {{ $t->notice_reason }}</p>@endif

                    <div class="flex flex-wrap items-center gap-2 mt-4">
                        <a href="https://wa.me/91{{ substr(preg_replace('/\D/', '', $t->phone), -10) }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold"><i class="fa-brands fa-whatsapp fa-fw"></i> WhatsApp reminder</a>
                        <a href="tel:{{ $t->phone }}" class="px-4 py-2 rounded-xl border border-ink-200 text-sm font-bold"><i class="fa-solid fa-phone fa-fw"></i> Call</a>
                        <details>
                            <summary class="px-4 py-2 rounded-xl border border-ink-200 text-sm font-bold cursor-pointer list-none"><i class="fa-solid fa-calendar-days fa-fw"></i> {{ $t->notice_date ? 'Change date' : 'Set leaving date' }}</summary>
                            <form method="POST" action="{{ route('owner.notice-period.update', $t) }}" class="mt-2 p-3 rounded-xl border border-ink-200 bg-ink-900/[0.02] grid grid-cols-2 gap-2 w-80">
                                @csrf @method('PATCH')
                                <label class="text-[11px] font-bold uppercase text-ink-900/60">Notice given<input type="date" name="notice_given_on" max="{{ date('Y-m-d') }}" value="{{ $t->notice_given_on?->format('Y-m-d') }}" class="w-full mt-1 px-2 py-2 rounded-lg border border-ink-200 text-sm font-normal"></label>
                                <label class="text-[11px] font-bold uppercase text-ink-900/60">Leaving on<input type="date" name="notice_date" required value="{{ $t->notice_date?->format('Y-m-d') }}" class="w-full mt-1 px-2 py-2 rounded-lg border border-ink-200 text-sm font-normal"></label>
                                <input name="notice_reason" maxlength="500" value="{{ $t->notice_reason }}" placeholder="Reason (optional)" class="col-span-2 px-3 py-2 rounded-lg border border-ink-200 text-sm">
                                <button class="col-span-2 px-3 py-2 rounded-lg bg-ink-950 text-cream text-sm font-bold">Save</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('owner.tenants.status', $t) }}" onsubmit="return confirm('{{ $t->forfeits ? 'Lock-in is not over yet. If this tenant leaves now, the security deposit is not returned. ' : '' }}Mark {{ addslashes($t->name) }} as moved out? Their bed becomes free.')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="left">
                            <button class="px-4 py-2 rounded-xl bg-ink-950 text-cream text-sm font-bold"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Mark moved out</button>
                        </form>
                        <form method="POST" action="{{ route('owner.notice-period.withdraw', $t) }}" class="ml-auto" onsubmit="return confirm('{{ addslashes($t->name) }} is staying? The notice is taken back.')">
                            @csrf
                            <button class="px-4 py-2 rounded-xl border border-emerald-300 text-emerald-700 text-sm font-bold"><i class="fa-solid fa-rotate-left fa-fw"></i> Staying (take notice back)</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@else
    <p class="text-sm text-ink-900/60 mb-3">{{ $termStats['with'] }} of {{ $termStats['active'] }} staying tenants have a notice period set. Change it right here in the list.</p>
    <div class="bg-white rounded-2xl border border-ink-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-ink-900/[0.03] text-left text-[11px] uppercase text-ink-900/60">
                <tr><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">PG / room</th><th class="px-4 py-3">Moved in</th><th class="px-4 py-3">Lock-in</th><th class="px-4 py-3">Notice period &amp; remark</th></tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse($terms as $t)
                    @php $lockEnd = $t->lockInEndsOn(); @endphp
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('owner.tenants.overview', $t) }}" class="font-semibold hover:underline">{{ $t->name }}</a><div class="text-xs text-ink-900/50">{{ $t->phone }}</div></td>
                        <td class="px-4 py-3">{{ $t->property?->name }}@if($t->room_number)<div class="text-xs text-ink-900/50">Room {{ $t->room_number }}{{ $t->bed_number ? ' / ' . $t->bed_number : '' }}</div>@endif</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $t->move_in_date?->format('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $lockEnd ? ($lockEnd->isPast() ? 'Over' : 'Till ' . $lockEnd->format('d M Y')) : '—' }}</td>
                        <td class="px-4 py-3">
                            @php $days = (int) $t->notice_period_days; $choices = [7 => '7 days', 15 => '15 days', 30 => '1 month', 60 => '2 months', 90 => '3 months']; if ($days && !isset($choices[$days])) { $choices[$days] = $t->noticePeriodLabel(); ksort($choices); } @endphp
                            <form method="POST" action="{{ route('owner.notice-period.terms', $t) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PATCH')
                                <select name="notice_period_days" class="px-2 py-1.5 rounded-lg border text-sm {{ $days ? 'border-sky-300 bg-sky-50 font-semibold' : 'border-ink-200 text-ink-900/50' }}">
                                    <option value="">No notice period</option>
                                    @foreach($choices as $val => $label)<option value="{{ $val }}" @selected($days === $val)>{{ $label }}</option>@endforeach
                                </select>
                                <input name="notice_remark" maxlength="255" value="{{ $t->notice_remark }}" placeholder="Remark" class="px-2 py-1.5 rounded-lg border border-ink-200 text-sm w-40">
                                <button class="px-3 py-1.5 rounded-lg bg-ink-950 text-cream text-xs font-bold">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-ink-900/50">No staying tenants found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $terms->links() }}</div>
@endif
@endsection
