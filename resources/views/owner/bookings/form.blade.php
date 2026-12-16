@extends('layouts.dashboard')
@section('title', $booking->exists ? 'Edit Booking' : 'New Booking')
@section('content')
@php
    $v = fn ($key, $default = null) => old($key, $booking->{$key} ?? $default);
    $date = fn ($key) => old($key, $booking->{$key}?->format('Y-m-d'));
@endphp

<div class="mb-6">
    <a href="{{ route('owner.bookings.index') }}" class="text-coral-500 font-bold">← Back to bookings</a>
    <h1 class="font-display font-black text-3xl mt-2">{{ $booking->exists ? 'Edit Booking' : 'New Booking' }}</h1>
    <p class="text-ink-900/60 mt-1">The tenant books a bed now and moves in later. On the check-in day press <b>Check in</b>: the Add Tenant form opens with these details filled in. Fields marked <span class="text-rose-500 font-bold">*</span> are required.</p>
</div>

@if($errors->any())
    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm max-w-4xl">
        <b>Please check:</b>
        <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ $booking->exists ? route('owner.bookings.update', $booking) : route('owner.bookings.store') }}" class="space-y-5 max-w-4xl" id="bookingForm">
    @csrf
    @if($booking->exists) @method('PATCH') @endif

    {{-- tenant --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-user fa-fw"></i> Tenant</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Full name <span class="text-rose-500">*</span></label>
                <input name="name" required maxlength="200" value="{{ $v('name') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Mobile number <span class="text-rose-500">*</span></label>
                <input name="phone" required inputmode="numeric" maxlength="15" value="{{ $v('phone') }}" placeholder="10-digit mobile" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Email</label>
                <input name="email" type="email" maxlength="150" value="{{ $v('email') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    {{-- PG and bed --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-house fa-fw"></i> PG &amp; bed</h2>
        <p class="text-xs text-ink-900/50 mb-4">A bed chosen here is kept for this tenant (it shows as <b>Reserved</b> in Rooms &amp; Beds) until they check in or the booking is cancelled.</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3">
                <label class="text-xs font-bold uppercase text-ink-900/60">Select PG <span class="text-rose-500">*</span></label>
                <select name="property_id" id="propertySelect" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <option value="">— Select property —</option>
                    @foreach($properties as $p)
                        <option value="{{ $p->id }}" @selected((int) $v('property_id') === $p->id)>{{ $p->name }}@if($p->locality) ({{ $p->locality->name }})@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2" id="bedWrap">
                <label class="text-xs font-bold uppercase text-ink-900/60">Bed to keep</label>
                <select name="bed_id" id="bedSelect" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200" disabled>
                    <option value="">— Select property first —</option>
                </select>
                <p class="text-xs text-ink-900/40 mt-1" id="bedHint"></p>
                <button type="button" id="manualToggle" class="text-xs text-coral-500 font-bold mt-1 underline">Beds not set up yet? Type the room</button>
            </div>
            <div id="manualWrap" class="hidden md:col-span-2 grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Room number</label>
                    <input name="room_number" id="roomInput" maxlength="50" value="{{ $v('room_number') }}" placeholder="e.g. 101" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Bed number</label>
                    <input name="bed_number" id="bedNoInput" maxlength="20" value="{{ $v('bed_number') }}" placeholder="e.g. A" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <button type="button" id="listToggle" class="col-span-2 text-left text-xs text-coral-500 font-bold underline">← Choose from the beds list instead</button>
            </div>
        </div>
    </div>

    {{-- money --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-indian-rupee-sign fa-fw"></i> Rent, security &amp; payment</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Monthly rent (₹) <span class="text-rose-500">*</span></label>
                <input name="monthly_rent" id="rentInput" type="number" min="0" step="1" required value="{{ $v('monthly_rent') !== null ? (float) $v('monthly_rent') : '' }}" placeholder="8000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Security deposit (₹)</label>
                <input name="security_deposit" type="number" min="0" step="1" value="{{ $v('security_deposit') !== null ? (float) $v('security_deposit') : '' }}" placeholder="Leave empty if none" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Paid now (₹)</label>
                <input name="amount_paid" id="paidInput" type="number" min="0" step="1" value="{{ (float) $v('amount_paid', 0) ?: '' }}" placeholder="0" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>

        <div id="payBlock" class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Paid by <span class="text-rose-500">*</span></label>
                <div class="mt-1 flex flex-wrap gap-2">
                    @foreach(\App\Models\Booking::METHODS as $key => $label)
                        <label class="px-3 py-2 rounded-xl border border-ink-200 text-sm font-semibold cursor-pointer has-[:checked]:bg-emerald-50 has-[:checked]:border-emerald-400">
                            <input type="radio" name="payment_method" value="{{ $key }}" @checked($v('payment_method', 'cash') === $key)> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Paid for</label>
                <select name="paid_for" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    @foreach(\App\Models\Booking::PAID_FOR as $key => $label)
                        <option value="{{ $key }}" @selected($v('paid_for', 'deposit') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-ink-900/50 mt-1">At check-in it is filled in as security paid, or as the first month's rent.</p>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">UPI / bank reference</label>
                <input name="payment_reference" maxlength="100" value="{{ $v('payment_reference') }}" placeholder="Optional" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    {{-- dates --}}
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-calendar-days fa-fw"></i> Dates</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Booked on <span class="text-rose-500">*</span></label>
                <input name="booked_on" type="date" required value="{{ $date('booked_on') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Check-in date <span class="text-rose-500">*</span></label>
                <input name="check_in_date" type="date" required value="{{ $date('check_in_date') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
        <div class="mt-4">
            <label class="text-xs font-bold uppercase text-ink-900/60">Notes</label>
            <textarea name="notes" rows="2" maxlength="1000" placeholder="e.g. Coming with parents, wants a window bed" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">{{ $v('notes') }}</textarea>
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="px-8 py-4 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-lg shadow-lg shadow-coral-500/30">✓ {{ $booking->exists ? 'Save changes' : 'Save booking' }}</button>
        <a href="{{ route('owner.bookings.index') }}" class="px-8 py-4 border border-ink-200 rounded-xl font-bold">Cancel</a>
    </div>
</form>

<script>
(function () {
    const prop = document.getElementById('propertySelect');
    const bed = document.getElementById('bedSelect');
    const hint = document.getElementById('bedHint');
    const rent = document.getElementById('rentInput');
    const bedWrap = document.getElementById('bedWrap');
    const manualWrap = document.getElementById('manualWrap');
    const paid = document.getElementById('paidInput');
    const payBlock = document.getElementById('payBlock');
    const urlTpl = "{{ route('owner.tenants.vacant-beds', ['property' => '__P__']) }}";
    const keepBed = "{{ old('bed_id', $booking->bed_id) }}";
    const bookingId = "{{ $booking->id }}";

    function showManual(on) {
        manualWrap.classList.toggle('hidden', !on);
        bedWrap.classList.toggle('hidden', on);
        if (on) { bed.value = ''; } else { document.getElementById('roomInput').value = ''; document.getElementById('bedNoInput').value = ''; }
    }
    document.getElementById('manualToggle').addEventListener('click', () => showManual(true));
    document.getElementById('listToggle').addEventListener('click', () => showManual(false));

    function loadBeds(selected) {
        const id = prop.value;
        bed.disabled = true; hint.textContent = '';
        if (!id) { bed.innerHTML = '<option value="">— Select property first —</option>'; return; }
        bed.innerHTML = '<option value="">Loading...</option>';
        const url = urlTpl.replace('__P__', id) + (bookingId ? '?booking=' + bookingId : '');
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw new Error(); return r.json(); })
            .then(beds => {
                let html = '<option value="">— No bed kept (choose at check-in) —</option>';
                beds.forEach(b => { html += `<option value="${b.id}" data-rent="${b.monthly_rent ?? ''}" ${String(b.id) === String(selected) ? 'selected' : ''}>${b.label}</option>`; });
                bed.innerHTML = html; bed.disabled = false;
                hint.textContent = beds.length ? beds.length + ' free bed(s).' : 'No free bed in this PG. You can still save the booking, or type the room.';
            })
            .catch(() => { bed.innerHTML = '<option value="">Could not load beds — try again</option>'; });
    }
    prop.addEventListener('change', () => loadBeds(''));
    bed.addEventListener('change', function () {
        const r = this.options[this.selectedIndex]?.getAttribute('data-rent');
        if (r && !rent.value) rent.value = parseInt(r, 10);
    });

    function syncPay() { payBlock.classList.toggle('hidden', !(parseFloat(paid.value) > 0)); }
    paid.addEventListener('input', syncPay);
    syncPay();

    if ({{ ($v('room_number') && !$v('bed_id')) ? 'true' : 'false' }}) { showManual(true); }
    if (prop.value) loadBeds(keepBed);
})();
</script>
@endsection
