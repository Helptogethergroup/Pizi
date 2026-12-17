@extends('layouts.dashboard')
@section('title', 'Checkout · ' . $tenant->name)
@section('content')
@php
    $rs = fn ($n) => '₹' . number_format((float) $n);
    $charges = old('charges', $prep['charges']);
    $checklist = old('checklist', $prep['checklist']);
    $bed = collect([$tenant->room_number ? 'Room ' . $tenant->room_number : null, $tenant->bed_number ? 'Bed ' . $tenant->bed_number : null])->filter()->implode(' · ');
@endphp

<div class="mb-6">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('owner.checkouts.index') }}" class="text-coral-500 font-bold">← Back</a>
    <h1 class="font-display font-black text-3xl mt-2">Checkout: {{ $tenant->name }}</h1>
    <p class="text-ink-900/60 mt-1">{{ $tenant->property?->name }}@if($bed) · {{ $bed }}@endif · {{ $tenant->phone }}@if($tenant->move_in_date) · stayed from {{ $tenant->move_in_date->format('d M Y') }}@endif</p>
</div>

@if($errors->any())
    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm max-w-4xl">
        <b>Please check:</b>
        <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        @if(old('confirmed_by'))<p class="mt-2 text-xs">Photos have to be chosen again.</p>@endif
    </div>
@endif

{{-- what to know before the checkout --}}
<div class="max-w-4xl flex flex-wrap gap-2 mb-5">
    @if($prep['no_notice'])
        <span class="px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"><i class="fa-solid fa-triangle-exclamation fa-fw"></i> No notice given</span>
    @elseif($prep['short_notice'])
        <span class="px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"><i class="fa-solid fa-triangle-exclamation fa-fw"></i> Short notice: {{ $prep['notice_days_given'] }} of {{ $prep['notice_agreed'] }} days</span>
    @elseif($prep['notice_given_on'])
        <span class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold"><i class="fa-solid fa-check fa-fw"></i> Notice given on {{ $prep['notice_given_on']->format('d M Y') }}</span>
    @endif
    @if($prep['forfeits'])
        <span class="px-3 py-1.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold"><i class="fa-solid fa-lock fa-fw"></i> Lock-in ends {{ $prep['lock_end']->format('d M Y') }}: the deposit is kept</span>
    @elseif($prep['lock_end'])
        <span class="px-3 py-1.5 rounded-full bg-ink-900/5 text-ink-900/70 text-xs font-bold"><i class="fa-solid fa-lock-open fa-fw"></i> Lock-in ended {{ $prep['lock_end']->format('d M Y') }}</span>
    @endif
    <span class="px-3 py-1.5 rounded-full bg-ink-900/5 text-ink-900/70 text-xs font-bold"><i class="fa-solid fa-vault fa-fw"></i> Deposit held {{ $rs($prep['deposit_held']) }}</span>
    @if($prep['bills_due'] > 0)<span class="px-3 py-1.5 rounded-full bg-rose-50 text-rose-700 text-xs font-bold"><i class="fa-solid fa-file-invoice fa-fw"></i> Unpaid bills {{ $rs($prep['bills_due']) }}</span>@endif
</div>

<form method="POST" action="{{ route('owner.checkouts.store', $tenant) }}" enctype="multipart/form-data" class="space-y-5 max-w-4xl" id="checkoutForm">
    @csrf

    {{-- 1. basic --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><span class="text-coral-500">1.</span> Leaving</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Checkout date <span class="text-rose-500">*</span></label>
                <input type="date" name="checkout_date" id="checkoutDate" required max="{{ date('Y-m-d') }}" value="{{ old('checkout_date', $prep['date']->format('Y-m-d')) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                <p class="text-[11px] text-ink-900/50 mt-1">Changing it works out the account again.</p>
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-ink-900/60">Reason for leaving</label>
                <input name="reason" maxlength="500" value="{{ old('reason', $tenant->notice_reason) }}" placeholder="Optional, e.g. job change, going home" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    {{-- 2. room check --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-1"><span class="text-coral-500">2.</span> Room check</h2>
        <p class="text-sm text-ink-900/60 mb-4">Tick what is fine. Write a note where something is wrong, and add its cost in the account below.</p>
        <div id="checkList" class="space-y-2">
            @foreach($checklist as $i => $item)
                <div class="check-row flex flex-wrap md:flex-nowrap items-center gap-3 p-3 rounded-xl border border-ink-100">
                    <input type="hidden" name="checklist[{{ $i }}][label]" value="{{ $item['label'] }}">
                    <label class="flex items-center gap-3 flex-1 min-w-[200px] cursor-pointer">
                        <input type="checkbox" name="checklist[{{ $i }}][ok]" value="1" @checked(!empty($item['ok'])) class="w-5 h-5 accent-emerald-600">
                        <span class="font-semibold text-sm">{{ $item['label'] }}</span>
                    </label>
                    <input name="checklist[{{ $i }}][note]" maxlength="255" value="{{ $item['note'] ?? '' }}" placeholder="Note (optional)" class="w-full md:w-64 px-3 py-2 rounded-lg border border-ink-200 text-sm">
                </div>
            @endforeach
        </div>
        <div class="flex gap-2 mt-3">
            <input id="newCheck" maxlength="120" placeholder="Add another item, e.g. AC remote returned" class="flex-1 px-3 py-2 rounded-lg border border-ink-200 text-sm">
            <button type="button" id="addCheck" class="px-4 py-2 rounded-lg bg-ink-900/5 font-bold text-sm">+ Add</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Electricity meter reading</label>
                <input type="number" step="0.01" min="0" name="meter_reading" value="{{ old('meter_reading') }}" placeholder="Units on the meter" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                @if($prep['last_meter'] !== null)<p class="text-[11px] text-ink-900/50 mt-1">Last reading saved: {{ rtrim(rtrim(number_format($prep['last_meter'], 2, '.', ''), '0'), '.') }}</p>@endif
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-ink-900/60">Room photos</label>
                <input type="file" name="photos[]" id="photoInput" accept="image/*" multiple class="w-full mt-1 px-4 py-2.5 rounded-xl border border-ink-200 text-sm file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-coral-50 file:text-coral-600 file:font-bold">
                <p class="text-[11px] text-ink-900/50 mt-1">Up to 12 photos: the room, the bed, any damage. They are kept with the checkout.</p>
            </div>
        </div>
        <div id="photoPreview" class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3"></div>
    </div>

    {{-- 3. account --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-1"><span class="text-coral-500">3.</span> Final account</h2>
        <p class="text-sm text-ink-900/60 mb-4">Unpaid bills come from Rent Collection. The last month is charged in full. Change or remove any other line.</p>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 flex items-center justify-between mb-3">
            <span class="font-semibold text-sm"><i class="fa-solid fa-vault fa-fw text-emerald-600"></i> Security deposit held</span>
            <span class="font-display font-black text-lg text-emerald-700">{{ $rs($prep['deposit_held']) }}</span>
        </div>

        <div id="chargeList" class="space-y-2">
            @foreach($charges as $i => $c)
                @if(($c['type'] ?? '') === 'bill')
                    <div class="charge-row flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-ink-100 bg-ink-900/[0.02]" data-fixed="1">
                        <span class="text-sm font-semibold"><i class="fa-solid fa-file-invoice fa-fw text-rose-500"></i> {{ $c['label'] }}</span>
                        <span class="font-bold charge-amount" data-amount="{{ $c['amount'] }}">{{ $rs($c['amount']) }}</span>
                    </div>
                @else
                    <div class="charge-row grid grid-cols-12 gap-2 items-center">
                        <select data-f="type" class="col-span-4 md:col-span-3 px-3 py-2.5 rounded-lg border border-ink-200 text-sm">
                            @foreach($types as $k => $label)<option value="{{ $k }}" @selected(($c['type'] ?? 'other') === $k)>{{ $label }}</option>@endforeach
                        </select>
                        <input data-f="label" maxlength="150" value="{{ $c['label'] ?? '' }}" placeholder="What for" class="col-span-8 md:col-span-6 px-3 py-2.5 rounded-lg border border-ink-200 text-sm">
                        <input data-f="amount" type="number" min="0" step="1" value="{{ isset($c['amount']) ? round((float) $c['amount']) : '' }}" placeholder="₹" class="col-span-9 md:col-span-2 px-3 py-2.5 rounded-lg border border-ink-200 text-sm font-bold">
                        <button type="button" class="remove-charge col-span-3 md:col-span-1 py-2.5 rounded-lg text-rose-600 hover:bg-rose-50" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2 mt-3">
            <button type="button" class="add-charge px-3 py-2 rounded-lg bg-ink-900/5 font-bold text-sm" data-type="electricity" data-label="Electricity bill">+ Electricity</button>
            <button type="button" class="add-charge px-3 py-2 rounded-lg bg-ink-900/5 font-bold text-sm" data-type="damage" data-label="">+ Damage</button>
            <button type="button" class="add-charge px-3 py-2 rounded-lg bg-ink-900/5 font-bold text-sm" data-type="rent" data-label="Rent">+ Rent</button>
            <button type="button" class="add-charge px-3 py-2 rounded-lg bg-ink-900/5 font-bold text-sm" data-type="other" data-label="">+ Other</button>
        </div>

        <div class="mt-5 border-t border-ink-100 pt-4 space-y-1 text-sm">
            <div class="flex justify-between"><span>Total to cut</span><b id="sumCharges">₹0</b></div>
            <div class="flex justify-between"><span>Deposit held</span><b>{{ $rs($prep['deposit_held']) }}</b></div>
            <div id="netBox" class="flex justify-between items-center mt-2 px-4 py-3 rounded-xl font-display font-black text-lg"></div>
        </div>
    </div>

    {{-- 4. settlement --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100" id="settleCard">
        <h2 class="font-display font-bold text-lg mb-1"><span class="text-coral-500">4.</span> Settle the money</h2>
        <p class="text-sm text-ink-900/60 mb-4" id="settleHelp"></p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="settleFields">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60" id="paidLabel">Paid now (₹)</label>
                <input type="number" name="paid_now" id="paidNow" min="0" step="1" value="{{ old('paid_now') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 font-bold">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">How</label>
                <select name="method" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    @foreach($methods as $k => $label)<option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">UPI / bank reference</label>
                <input name="reference" maxlength="100" value="{{ old('reference') }}" placeholder="Optional" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
        <div id="refundDaysBox" class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200">
            <label class="text-xs font-bold uppercase text-amber-800">The rest of the deposit is returned within</label>
            <div class="flex items-center gap-2 mt-1">
                <input type="number" name="refund_days" id="refundDays" min="0" max="365" value="{{ old('refund_days', $prep['refund_days']) }}" placeholder="e.g. 7" class="w-28 px-4 py-3 rounded-xl border border-amber-300 bg-white font-bold">
                <span class="font-semibold text-sm">days of leaving</span>
            </div>
            <p class="text-[11px] text-amber-800/80 mt-1">You decide this. The tenant gets it on WhatsApp, and the checkout shows the refund as pending until you save it.</p>
        </div>
    </div>

    {{-- 5. tenant agrees --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-1"><span class="text-coral-500">5.</span> Tenant agrees</h2>
        <p class="text-sm text-ink-900/60 mb-4">Show the account to the tenant. An OTP goes to their phone ({{ $tenant->phone }}); they tell it to you when they agree.</p>
        @php $by = old('confirmed_by', 'otp'); @endphp
        <div class="flex flex-wrap gap-3 mb-4">
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer"><input type="radio" name="confirmed_by" value="otp" @checked($by === 'otp') class="confirm-by"> <span class="font-semibold text-sm">Tenant gives the OTP</span></label>
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer"><input type="radio" name="confirmed_by" value="owner" @checked($by === 'owner') class="confirm-by"> <span class="font-semibold text-sm">Tenant is not here</span></label>
        </div>
        <div id="otpBox" class="p-4 rounded-xl bg-amber-50 border border-amber-200">
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" id="sendOtp" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm">Send OTP to tenant</button>
                <input name="otp" id="otpInput" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="Enter OTP" class="w-36 px-4 py-2.5 rounded-xl border border-amber-300 bg-white tracking-widest font-bold text-center">
            </div>
            <p id="otpMsg" class="text-xs mt-2 font-semibold"></p>
        </div>
        <div id="ownerBox" class="hidden">
            <label class="text-xs font-bold uppercase text-ink-900/60">Why no OTP? <span class="text-rose-500">*</span></label>
            <input name="confirm_note" id="confirmNote" maxlength="255" value="{{ old('confirm_note') }}" placeholder="e.g. Tenant left without telling, phone switched off" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            <p class="text-[11px] text-ink-900/50 mt-1">The receipt will say the tenant did not confirm.</p>
        </div>
        <div class="mt-4">
            <label class="text-xs font-bold uppercase text-ink-900/60">Notes</label>
            <textarea name="notes" maxlength="1000" rows="2" placeholder="Optional" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">{{ old('notes') }}</textarea>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button class="px-6 py-3.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold shadow-lg shadow-coral-500/30"><i class="fa-solid fa-right-from-bracket fa-fw"></i> Complete checkout</button>
        <span class="text-xs text-ink-900/50">The tenant becomes Left and the bed is freed.</span>
    </div>
</form>

<template id="chargeTpl">
    <div class="charge-row grid grid-cols-12 gap-2 items-center">
        <select data-f="type" class="col-span-4 md:col-span-3 px-3 py-2.5 rounded-lg border border-ink-200 text-sm">
            @foreach($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
        </select>
        <input data-f="label" maxlength="150" placeholder="What for" class="col-span-8 md:col-span-6 px-3 py-2.5 rounded-lg border border-ink-200 text-sm">
        <input data-f="amount" type="number" min="0" step="1" placeholder="₹" class="col-span-9 md:col-span-2 px-3 py-2.5 rounded-lg border border-ink-200 text-sm font-bold">
        <button type="button" class="remove-charge col-span-3 md:col-span-1 py-2.5 rounded-lg text-rose-600 hover:bg-rose-50" title="Remove"><i class="fa-solid fa-xmark"></i></button>
    </div>
</template>

<script>
(function () {
    var held = {{ (float) $prep['deposit_held'] }}, tenantName = @json($tenant->name);
    var form = document.getElementById('checkoutForm');
    var list = document.getElementById('chargeList');
    var fmt = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };

    // the date changes the account (last month's rent, lock-in): load it again
    document.getElementById('checkoutDate').addEventListener('change', function () {
        if (this.value) { location.href = '{{ route('owner.checkouts.create', $tenant) }}?date=' + this.value; }
    });

    // room check: add an item
    var checkList = document.getElementById('checkList');
    document.getElementById('addCheck').addEventListener('click', function () {
        var input = document.getElementById('newCheck'), label = input.value.trim();
        if (!label) { input.focus(); return; }
        var i = checkList.querySelectorAll('.check-row').length + Date.now() % 1000;
        var row = document.createElement('div');
        row.className = 'check-row flex flex-wrap md:flex-nowrap items-center gap-3 p-3 rounded-xl border border-ink-100';
        row.innerHTML = '<input type="hidden" name="checklist[' + i + '][label]"><label class="flex items-center gap-3 flex-1 min-w-[200px] cursor-pointer"><input type="checkbox" name="checklist[' + i + '][ok]" value="1" checked class="w-5 h-5 accent-emerald-600"><span class="font-semibold text-sm"></span></label><input name="checklist[' + i + '][note]" maxlength="255" placeholder="Note (optional)" class="w-full md:w-64 px-3 py-2 rounded-lg border border-ink-200 text-sm">';
        row.querySelector('input[type=hidden]').value = label;
        row.querySelector('span').textContent = label;
        checkList.appendChild(row);
        input.value = '';
    });

    // photos: previews with a caption each
    var photoInput = document.getElementById('photoInput'), preview = document.getElementById('photoPreview');
    photoInput.addEventListener('change', function () {
        preview.innerHTML = '';
        var files = Array.prototype.slice.call(this.files);
        if (files.length > 12) { alert('Choose up to 12 photos.'); this.value = ''; return; }
        files.forEach(function (f, i) {
            var box = document.createElement('div');
            box.className = 'rounded-xl border border-ink-100 overflow-hidden';
            var img = document.createElement('img');
            img.className = 'w-full h-28 object-cover';
            img.src = URL.createObjectURL(f);
            var cap = document.createElement('input');
            cap.name = 'photo_captions[' + i + ']'; cap.maxLength = 100; cap.placeholder = 'Caption (optional)';
            cap.className = 'w-full px-2 py-1.5 text-xs border-t border-ink-100';
            box.appendChild(img); box.appendChild(cap); preview.appendChild(box);
        });
    });

    // the account
    function addCharge(type, label) {
        var row = document.getElementById('chargeTpl').content.firstElementChild.cloneNode(true);
        row.querySelector('[data-f=type]').value = type;
        row.querySelector('[data-f=label]').value = label || '';
        list.appendChild(row);
        (label ? row.querySelector('[data-f=amount]') : row.querySelector('[data-f=label]')).focus();
        recalc();
    }
    document.querySelectorAll('.add-charge').forEach(function (b) {
        b.addEventListener('click', function () { addCharge(b.dataset.type, b.dataset.label); });
    });
    list.addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-charge');
        if (btn) { btn.closest('.charge-row').remove(); recalc(); }
    });
    list.addEventListener('input', recalc);

    var paidNow = document.getElementById('paidNow'), touchedPaid = {{ old('paid_now') !== null ? 'true' : 'false' }};
    paidNow.addEventListener('input', function () { touchedPaid = true; settle(); });
    var net = 0;

    function recalc() {
        var total = 0;
        list.querySelectorAll('.charge-row').forEach(function (r) {
            var fixed = r.querySelector('.charge-amount');
            total += fixed ? parseFloat(fixed.dataset.amount) || 0 : parseFloat(r.querySelector('[data-f=amount]').value) || 0;
        });
        document.getElementById('sumCharges').textContent = fmt(total);
        net = Math.round((held - total) * 100) / 100;
        var box = document.getElementById('netBox');
        if (net > 0) { box.className = 'flex justify-between items-center mt-2 px-4 py-3 rounded-xl font-display font-black text-lg bg-emerald-50 text-emerald-700'; box.innerHTML = '<span>Owner returns to tenant</span><span>' + fmt(net) + '</span>'; }
        else if (net < 0) { box.className = 'flex justify-between items-center mt-2 px-4 py-3 rounded-xl font-display font-black text-lg bg-rose-50 text-rose-700'; box.innerHTML = '<span>Tenant pays the owner</span><span>' + fmt(-net) + '</span>'; }
        else { box.className = 'flex justify-between items-center mt-2 px-4 py-3 rounded-xl font-display font-black text-lg bg-ink-900/5'; box.innerHTML = '<span>Nothing to pay either way</span><span>₹0</span>'; }
        if (!touchedPaid) { paidNow.value = Math.abs(Math.round(net)); }
        settle();
    }

    function settle() {
        var help = document.getElementById('settleHelp'), fields = document.getElementById('settleFields');
        var refundBox = document.getElementById('refundDaysBox'), days = document.getElementById('refundDays');
        var paid = parseFloat(paidNow.value) || 0;
        paidNow.max = Math.abs(Math.round(net));
        fields.classList.toggle('hidden', net === 0);
        if (net > 0) {
            document.getElementById('paidLabel').textContent = 'Returning now (₹)';
            help.textContent = 'You return ' + fmt(net) + '. Give it all now, or part now and the rest later.';
        } else if (net < 0) {
            document.getElementById('paidLabel').textContent = 'Tenant paying now (₹)';
            help.textContent = 'The tenant pays ' + fmt(-net) + '. Anything not paid now stays as "Tenant still owes".';
        } else {
            help.textContent = 'The deposit covers the account exactly. Nothing to pay.';
        }
        var pending = net > 0 && paid < net - 0.009;
        refundBox.classList.toggle('hidden', !(net > 0));
        days.required = pending;
    }

    // who confirms
    function confirmBy() {
        var otp = form.querySelector('.confirm-by:checked').value === 'otp';
        document.getElementById('otpBox').classList.toggle('hidden', !otp);
        document.getElementById('ownerBox').classList.toggle('hidden', otp);
        document.getElementById('otpInput').required = otp;
        document.getElementById('confirmNote').required = !otp;
    }
    form.querySelectorAll('.confirm-by').forEach(function (r) { r.addEventListener('change', confirmBy); });
    confirmBy();

    var send = document.getElementById('sendOtp'), msg = document.getElementById('otpMsg');
    send.addEventListener('click', async function () {
        send.disabled = true; msg.className = 'text-xs mt-2 font-semibold text-ink-900/60'; msg.textContent = 'Sending...';
        try {
            var res = await fetch('{{ route('owner.checkouts.otp', $tenant) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } });
            var d = await res.json();
            msg.className = 'text-xs mt-2 font-semibold ' + (d.ok ? 'text-emerald-700' : 'text-rose-600');
            msg.textContent = d.message || (d.ok ? 'OTP sent.' : 'Could not send the OTP.');
            if (d.ok) { send.textContent = 'Resend OTP'; document.getElementById('otpInput').focus(); setTimeout(function () { send.disabled = false; }, 30000); return; }
        } catch (e) { msg.className = 'text-xs mt-2 font-semibold text-rose-600'; msg.textContent = 'Could not send the OTP. Check the internet and try again.'; }
        send.disabled = false;
    });

    // number the account lines before sending, and say what is about to happen
    form.addEventListener('submit', function (e) {
        var i = 0;
        list.querySelectorAll('.charge-row').forEach(function (r) {
            if (r.dataset.fixed) { return; }
            ['type', 'label', 'amount'].forEach(function (f) { r.querySelector('[data-f=' + f + ']').name = 'charges[' + i + '][' + f + ']'; });
            i++;
        });
        var text = net > 0 ? 'Owner returns ' + fmt(net) : (net < 0 ? 'Tenant pays ' + fmt(-net) : 'Nothing to pay');
        if (!confirm('Complete the checkout of ' + tenantName + '?\n\n' + text + '.\nThe tenant becomes Left and the bed is freed.')) { e.preventDefault(); }
    });

    recalc();
})();
</script>
@endsection
