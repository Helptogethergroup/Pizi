@extends('layouts.dashboard')
@section('title', 'Add Tenant')
@section('content')

<div class="mb-6">
    <a href="{{ route('owner.tenants.index') }}" class="text-coral-500 font-bold">← Back to tenants</a>
    <h1 class="font-display font-black text-3xl mt-2">Add New Tenant</h1>
    <p class="text-ink-900/60 mt-1">Fill basic details. KYC documents can be uploaded next. Fields marked <span class="text-rose-500 font-bold">*</span> are required.</p>
</div>

<form method="POST" action="{{ route('owner.tenants.store') }}" class="space-y-5 max-w-4xl" id="tenantForm" enctype="multipart/form-data">
    @csrf
    @if($booking ?? null)
        @php
            $bk = $booking;
            $bkLine = 'Booked on ' . $bk->booked_on->format('d M Y') . ', check-in ' . $bk->check_in_date->format('d M Y')
                . ($bk->amount_paid > 0 ? '. Paid at booking: Rs ' . number_format($bk->amount_paid) . ' by ' . (\App\Models\Booking::METHODS[$bk->payment_method] ?? $bk->payment_method)
                    . ($bk->payment_reference ? ' (ref ' . $bk->payment_reference . ')' : '') . ' for ' . strtolower(\App\Models\Booking::PAID_FOR[$bk->paid_for] ?? $bk->paid_for) : '')
                . ($bk->notes ? '. ' . $bk->notes : '') . '.';
        @endphp
        <input type="hidden" name="booking_id" value="{{ $bk->id }}">
        <input type="hidden" name="notes" value="{{ old('notes', $bkLine) }}">
        <div class="p-5 rounded-2xl border-2 border-emerald-300 bg-emerald-50/60">
            <div class="font-display font-bold text-lg text-emerald-800"><i class="fa-solid fa-right-to-bracket fa-fw"></i> Check-in of {{ $bk->name }}</div>
            <p class="text-sm text-emerald-900/80 mt-1">Filled in from the booking: name, phone, PG{{ $bk->bed_id ? ', the kept bed' : '' }}, rent, security and what was paid. Fill the rest (Aadhaar, photo, address, lock-in, notice) and press <b>Create Tenant</b>. The booking is then marked <b>Checked in</b>.</p>
            <p class="text-xs text-emerald-900/70 mt-2">{{ $bkLine }}</p>
        </div>
    @endif

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-house fa-fw"></i> Property &amp; Room Assignment</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3">
                <label class="text-xs font-bold uppercase text-ink-900/60">Select PG <span class="text-rose-500">*</span></label>
                <select name="property_id" id="propertySelect" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <option value="">— Select property —</option>
                    @foreach($properties as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->locality?->name }})</option>
                    @endforeach
                </select>
            </div>

            <!-- BED DROPDOWN (default mode) -->
            <div class="md:col-span-2" id="bedDropdownWrap">
                <label class="text-xs font-bold uppercase text-ink-900/60">Available Bed</label>
                <select name="bed_id" id="bedSelect" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200" disabled>
                    <option value="">— Select property first —</option>
                </select>
                <p class="text-xs text-ink-900/40 mt-1" id="bedHint"></p>
                <button type="button" id="manualEntryToggle" class="text-xs text-coral-500 font-bold mt-1 underline">
                    Room/bed not set up yet? Enter manually
                </button>
            </div>

            <!-- MANUAL ENTRY FALLBACK (hidden by default) -->
            <div id="manualEntryWrap" class="hidden md:col-span-2 grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Room Number</label>
                    <input name="room_number" id="roomNumberInput" placeholder="e.g. 101" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Bed Number</label>
                    <input name="bed_number" id="bedNumberInput" placeholder="e.g. A" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div class="col-span-2">
                    <button type="button" id="dropdownEntryToggle" class="text-xs text-coral-500 font-bold underline">
                        ← Use available beds dropdown instead
                    </button>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Monthly Rent (₹) <span class="text-rose-500">*</span></label>
                <input name="monthly_rent" id="monthlyRentInput" type="number" min="0" placeholder="8000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div class="md:col-span-3">
                <label class="text-xs font-bold uppercase text-ink-900/60">Security Deposit</label>
                <div class="mt-1 flex flex-wrap gap-3">
                    <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                        <input type="radio" name="deposit_mode" value="with" checked class="deposit-mode"> <span class="font-semibold text-sm">With security</span>
                    </label>
                    <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                        <input type="radio" name="deposit_mode" value="without" class="deposit-mode"> <span class="font-semibold text-sm">Without security</span>
                    </label>
                </div>
                <p class="text-xs text-ink-900/50 mt-2">
                    <b>Security deposit</b> is money the tenant gives once and gets back when they leave. It does not pay any rent bill.
                    Choose <b>Without security</b> for a tenant who stays a month or two, or whom you know, and takes no deposit.
                </p>
            </div>
            <div id="depositFields" class="md:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Security Deposit Amount (₹)</label>
                    <input name="security_deposit" id="securityDepositInput" type="number" min="0" placeholder="19000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Paid by Tenant So Far (₹)</label>
                    <input name="security_deposit_paid" id="depositPaidInput" type="number" min="0" placeholder="10000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div class="flex items-end">
                    <p id="depositPending" class="text-sm font-bold px-4 py-3 text-ink-900/50">Pending: ₹0</p>
                </div>
                <div class="md:col-span-3">
                    <label class="text-xs font-bold uppercase text-ink-900/60">Deposit returned within (days after leaving)</label>
                    <div class="flex items-center gap-2 mt-1">
                        <input name="deposit_refund_days" type="number" min="0" max="365" value="{{ old('deposit_refund_days') }}" placeholder="e.g. 7" class="w-32 px-4 py-3 rounded-xl border border-ink-200">
                        <span class="text-sm text-ink-900/60">days. Your own rule: 5, 7, 15 or any number.</span>
                    </div>
                </div>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Move-in Date <span class="text-rose-500">*</span></label>
                <input name="move_in_date" type="date" value="{{ date('Y-m-d') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>

            <div class="md:col-span-3 border-t border-ink-100 pt-4 mt-1">
                <h3 class="text-sm font-bold text-ink-900/70 mb-1"><i class="fa-solid fa-sack-dollar fa-fw"></i> Advance Rent (Optional)</h3>
                <p class="text-xs text-ink-900/50 mb-3">
                    <b>Advance rent</b> is rent paid early for the coming months. It is not refunded, and it marks those months' bills as paid.
                    Do not enter the security deposit here.
                </p>
            </div>
            <div class="md:col-span-3 flex flex-wrap gap-3">
                <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                    <input type="radio" name="advance_mode" value="without" checked class="advance-mode"> <span class="font-semibold text-sm">Without advance</span>
                </label>
                <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                    <input type="radio" name="advance_mode" value="with" class="advance-mode"> <span class="font-semibold text-sm">With advance rent</span>
                </label>
            </div>
            <div id="advanceFields" class="hidden md:col-span-3 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Advance Rent (Months)</label>
                    <select name="advance_rent_months" id="advanceMonthsSelect" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                        @for($m = 1; $m <= 11; $m++)
                            <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? 'Month' : 'Months' }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Advance Amount (₹)</label>
                    <input name="advance_rent_amount" id="advanceAmountInput" type="number" min="0" placeholder="16000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <p class="text-xs text-ink-900/40 mt-1">Monthly rent × months. Edit if different.</p>
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-ink-900/60">Paid by Tenant So Far (₹)</label>
                    <input name="advance_rent_collected" id="advanceCollectedInput" type="number" min="0" placeholder="10000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                </div>
                <div class="flex items-center">
                    <p id="advancePending" class="text-sm font-bold px-2 py-3 text-ink-900/50">Pending: ₹0</p>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-lock fa-fw"></i> Lock-in Period <span class="text-xs font-semibold text-ink-900/40 normal-case">(optional)</span></h2>
        <p class="text-xs text-ink-900/50 mb-4"><b>Lock-in</b> is the minimum time the tenant agrees to stay. Choose <b>Without lock-in</b> if there is none.</p>
        <div class="flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="lock_in_mode" value="without" checked class="lockin-mode"> <span class="font-semibold text-sm">Without lock-in</span>
            </label>
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="lock_in_mode" value="with" class="lockin-mode"> <span class="font-semibold text-sm">With lock-in</span>
            </label>
            <select name="lock_in_months" id="lockInMonths" disabled class="hidden px-4 py-3 rounded-xl border border-ink-200">
                @for($m = 1; $m <= 11; $m++)
                    <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? 'month' : 'months' }}</option>
                @endfor
            </select>
        </div>
    </div>
    <div class="bg-white p-6 rounded-2xl border border-ink-100" id="noticeBox">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-bell fa-fw"></i> Notice Period <span class="text-xs font-semibold text-ink-900/40 normal-case">(optional)</span></h2>
        <p class="text-xs text-ink-900/50 mb-4"><b>Notice period</b> is how long before leaving the tenant must tell you.</p>
        <div class="flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="notice_mode" value="without" class="notice-mode"> <span class="font-semibold text-sm">Without notice period</span>
            </label>
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="notice_mode" value="with" checked class="notice-mode"> <span class="font-semibold text-sm">With notice period</span>
            </label>
        </div>
        <p id="noticeWithLine" class="mt-3 text-sm text-ink-900/70"><i class="fa-solid fa-circle-info fa-fw"></i> The tenant must give this much notice before leaving the PG.</p>
        <p id="noticeWithoutLine" class="hidden mt-3 text-sm text-ink-900/70"><i class="fa-solid fa-circle-info fa-fw"></i> The tenant can leave without giving any notice.</p>
        <div id="noticeFields" class="mt-3 flex flex-wrap items-end gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Notice</label>
                <select name="notice_unit" id="noticeUnit" class="block mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <option value="months">In months</option>
                    <option value="days">In days (type it)</option>
                </select>
            </div>
            <div id="noticeMonthsWrap">
                <label class="text-xs font-bold uppercase text-ink-900/60">Months</label>
                <select name="notice_months" id="noticeMonths" class="block mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    @for($m = 1; $m <= 11; $m++)
                        <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? 'month' : 'months' }}</option>
                    @endfor
                </select>
            </div>
            <div id="noticeDaysWrap" class="hidden">
                <label class="text-xs font-bold uppercase text-ink-900/60">Days</label>
                <input name="notice_days" id="noticeDays" type="number" min="1" max="365" placeholder="15" class="block mt-1 w-32 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
        <div class="mt-4">
            <label class="text-xs font-bold uppercase text-ink-900/60">Remark <span class="normal-case font-semibold text-ink-900/40">(optional)</span></label>
            <textarea name="notice_remark" rows="2" maxlength="500" placeholder="e.g. Owner has agreed the notice can be 15 days" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200"></textarea>
        </div>
    </div>
    <div class="bg-white p-6 rounded-2xl border-2 border-emerald-200 relative overflow-hidden">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-id-badge fa-fw"></i> Aadhaar Verification (Instant KYC)</h2>
        <p class="text-xs text-ink-900/50 mb-4">Through DigiLocker: press Start, the tenant opens the link on their own phone and taps Allow. Name, date of birth, gender and address fill in below by themselves. No document upload needed.</p>

        <div id="aadhaarStep0">
            <button type="button" id="aadhaarStartBtn" class="px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-bold">Start Aadhaar Verification</button>
        </div>

        <div id="aadhaarStepLink" class="hidden mt-3">
            <p class="text-sm text-ink-900/70">The tenant opens this link on their own phone, signs in to DigiLocker and taps <b>Allow</b>. Wait here, the details fill in by themselves.</p>
            <div class="mt-2 flex flex-wrap gap-2 items-center">
                <input type="text" id="aadhaarLink" readonly class="flex-1 min-w-[220px] px-3 py-2.5 rounded-xl border border-ink-200 text-xs">
                <button type="button" id="aadhaarCopyBtn" class="px-4 py-2.5 bg-ink-900 text-white rounded-xl text-sm font-bold">Copy link</button>
                <a id="aadhaarWaBtn" href="#" target="_blank" rel="noopener" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-bold">Send on WhatsApp</a>
                <a id="aadhaarOpenBtn" href="#" target="_blank" rel="noopener" class="px-4 py-2.5 border border-ink-200 rounded-xl text-sm font-bold">Open on this phone</a>
            </div>
            <p class="text-xs text-ink-900/50 mt-2"><i class="fa-solid fa-spinner fa-spin fa-fw"></i> Waiting for the tenant to tap Allow...</p>
        </div>

        <p id="aadhaarStatus" class="text-xs mt-2"></p>

        <div id="aadhaarVerifiedBadge" class="hidden mt-2 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2 text-emerald-700 text-sm font-bold">
            <i class="fa-solid fa-circle-check fa-fw"></i> Aadhaar verified — details below auto-filled. KYC will be marked Approved automatically.
        </div>

        <input type="hidden" name="aadhaar_verified" id="aadhaarVerifiedInput" value="0">
        <input type="hidden" name="aadhaar_number_masked" id="aadhaarMaskedInput" value="">
        <input type="hidden" name="aadhaar_name" id="aadhaarNameInput" value="">
        <input type="hidden" name="aadhaar_photo_base64" id="aadhaarPhotoInput" value="">
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-user fa-fw"></i> Personal Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Full Name <span class="text-rose-500">*</span></label>
                <input name="name" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Phone Number <span class="text-rose-500">*</span></label>
                <input name="phone" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200" placeholder="10-digit mobile — used for tenant's OTP login">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Email</label>
                <input name="email" type="email" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Date of Birth</label>
                <input name="dob" type="date" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Gender</label>
                <select name="gender" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <option value="">— Select —</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Occupation</label>
                <input name="occupation" placeholder="Student / Working Professional" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-ink-900/60">Company / College</label>
                <input name="company_college" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-location-dot fa-fw"></i> Permanent Address</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="text-xs font-bold uppercase text-ink-900/60">Address</label>
                <textarea name="address_line" rows="2" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200"></textarea>
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">City</label>
                <input name="city" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">State</label>
                <input name="state" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Pincode</label>
                <input name="pincode" maxlength="6" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-triangle-exclamation fa-fw"></i> Emergency Contact</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Contact Name</label>
                <input name="emergency_name" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Contact Phone</label>
                <input name="emergency_phone" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Relation</label>
                <input name="emergency_relation" placeholder="Father / Mother / Spouse" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100" id="photoBox">
        <style>
            @keyframes pzPop { 0% { transform: scale(.4); opacity: 0 } 60% { transform: scale(1.08); opacity: 1 } 100% { transform: scale(1); opacity: 1 } }
            @keyframes pzRing { to { stroke-dashoffset: 0 } }
            @keyframes pzTick { to { stroke-dashoffset: 0 } }
            @keyframes pzFade { 0%, 70% { opacity: 1 } 100% { opacity: 0 } }
            .pz-done { animation: pzPop .45s ease-out both, pzFade 2.2s ease-in .3s forwards; }
            .pz-done .pz-ring { stroke-dasharray: 189; stroke-dashoffset: 189; animation: pzRing .6s ease-out .1s forwards; }
            .pz-done .pz-tick { stroke-dasharray: 40; stroke-dashoffset: 40; animation: pzTick .35s ease-out .6s forwards; }
            @media (prefers-reduced-motion: reduce) { .pz-done, .pz-done .pz-ring, .pz-done .pz-tick { animation-duration: .01s; animation-delay: 0s } }
        </style>
        <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
            <div>
                <h2 class="font-display font-bold text-lg"><i class="fa-solid fa-camera fa-fw"></i> Tenant Photo <span class="text-xs font-semibold text-ink-900/40 normal-case">(optional)</span></h2>
                <p class="text-xs text-ink-900/50 mt-1">JPG, PNG or WEBP, up to 10 MB.</p>
            </div>
            <div class="inline-flex p-1 rounded-xl bg-ink-900/5 text-sm font-bold">
                <label class="cursor-pointer"><input type="radio" name="photo_mode" value="live" class="sr-only peer photo-mode" checked><span class="block px-4 py-2 rounded-lg text-ink-900/60 peer-checked:bg-ink-900 peer-checked:text-white transition"><i class="fa-solid fa-video fa-fw"></i> Camera</span></label>
                <label class="cursor-pointer"><input type="radio" name="photo_mode" value="upload" class="sr-only peer photo-mode"><span class="block px-4 py-2 rounded-lg text-ink-900/60 peer-checked:bg-ink-900 peer-checked:text-white transition"><i class="fa-solid fa-upload fa-fw"></i> Upload</span></label>
            </div>
        </div>

        {{-- the one file that is sent with the form, whichever way the photo was taken --}}
        <input type="file" name="tenant_photo" id="tenantPhotoInput" accept="image/jpeg,image/png,image/webp" class="hidden">

        <div class="flex flex-wrap items-center gap-6">
            <div id="photoFrame" class="relative w-48 h-48 sm:w-56 sm:h-56 rounded-2xl overflow-hidden bg-ink-950 ring-2 ring-ink-900/10 shrink-0">
                <video id="photoVideo" class="w-full h-full object-cover hidden -scale-x-100" autoplay playsinline muted></video>
                <img id="photoShot" alt="Tenant photo" class="w-full h-full object-cover hidden">
                <div id="photoIdle" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-cream/60 text-sm px-4 text-center">
                    <i class="fa-solid fa-user text-4xl"></i><span id="photoIdleText">No photo yet</span>
                </div>
                <div id="photoDone" class="hidden absolute inset-0 items-center justify-center bg-white/75 backdrop-blur-sm">
                    <svg viewBox="0 0 72 72" class="w-20 h-20" aria-hidden="true">
                        <circle class="pz-ring" cx="36" cy="36" r="30" fill="none" stroke="#10b981" stroke-width="5" stroke-linecap="round" transform="rotate(-90 36 36)"/>
                        <path class="pz-tick" d="M22 37 L32 47 L51 26" fill="none" stroke="#10b981" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <span id="photoBadge" class="hidden absolute bottom-2 right-2 w-8 h-8 rounded-full bg-emerald-500 text-white items-center justify-center shadow"><i class="fa-solid fa-check"></i></span>
            </div>

            <div class="min-w-[14rem] space-y-3">
                <div id="photoLive" class="flex flex-wrap gap-2">
                    <button type="button" id="photoOpenBtn" class="px-5 py-2.5 bg-ink-900 text-white rounded-xl text-sm font-bold"><i class="fa-solid fa-camera fa-fw"></i> Open camera</button>
                    <button type="button" id="photoSnapBtn" class="hidden px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl text-sm font-bold"><i class="fa-solid fa-circle-dot fa-fw"></i> Take photo</button>
                    <button type="button" id="photoRetakeBtn" class="hidden px-5 py-2.5 border border-ink-200 rounded-xl text-sm font-bold"><i class="fa-solid fa-rotate-left fa-fw"></i> Retake</button>
                </div>
                <div id="photoUpload" class="hidden">
                    <label class="inline-flex items-center gap-2 px-5 py-2.5 bg-ink-900 text-white rounded-xl text-sm font-bold cursor-pointer"><i class="fa-solid fa-folder-open fa-fw"></i> <span id="photoChooseText">Choose photo</span>
                        <input type="file" id="photoManualInput" accept="image/jpeg,image/png,image/webp" class="hidden">
                    </label>
                </div>
                <p id="photoMsg" class="text-sm min-h-[1.25rem]" role="status" aria-live="polite"></p>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100" id="policeBox">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-shield-halved fa-fw"></i> Police Verification</h2>
        <p class="text-xs text-ink-900/50 mb-4">Has the tenant's police verification been done?</p>
        <div class="flex flex-wrap gap-3">
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="police_verification" value="yes" class="w-4 h-4" @checked(old('police_verification') === 'yes')>
                <span class="font-bold text-sm">Yes, it is done</span>
            </label>
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="police_verification" value="no" class="w-4 h-4" @checked(old('police_verification', 'no') === 'no')>
                <span class="font-bold text-sm">No, it is still pending</span>
            </label>
        </div>
        <div id="policeFileBox" class="hidden mt-4">
            <label class="text-xs font-bold uppercase text-ink-900/60">Police verification document (PDF or photo, up to 30 MB)</label>
            <input type="file" name="police_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/*" class="w-full mt-1 text-sm">
        </div>
        <p id="policePendingNote" class="mt-4 text-sm bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3"><i class="fa-solid fa-hourglass-half fa-fw"></i> It will show as <b>Pending</b> to you and to the tenant until the document is uploaded. You can upload it later from the tenant's page.</p>
    </div>
    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-circle-check fa-fw"></i> KYC (Walk-in Verification)</h2>
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="kyc_verified_now" value="1" id="kycCheckbox" class="mt-1 w-5 h-5">
            <span class="text-base font-semibold text-ink-900">
                I have verified this tenant's Aadhaar/PAN myself.
                <span class="block text-ink-900/60 text-sm font-normal mt-0.5">KYC will be marked Approved. You can upload documents later.</span>
            </span>
        </label>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-ink-100" id="signatureBox">
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-signature fa-fw"></i> Signatures <span class="text-xs font-semibold text-ink-900/40 normal-case">(optional)</span></h2>
        <p class="text-xs text-ink-900/50 mb-4">The tenant and the owner each sign here with a finger, a stylus or the mouse. Both are optional and are saved with the tenant.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach(['tenant' => 'Tenant signature', 'owner' => 'Owner signature'] as $who => $label)
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs font-bold uppercase text-ink-900/60">{{ $label }}</span>
                        <button type="button" class="sig-clear text-xs font-bold text-coral-600 underline" data-for="{{ $who }}">Clear</button>
                    </div>
                    <canvas class="sig-pad w-full h-40 bg-white border-2 border-dashed border-ink-200 rounded-xl" data-for="{{ $who }}" style="touch-action:none"></canvas>
                    <p class="sig-hint text-[11px] text-ink-900/40 mt-1" data-for="{{ $who }}">Sign inside the box</p>
                    <input type="hidden" name="{{ $who }}_signature" id="{{ $who }}SignatureInput">
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="px-8 py-4 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-lg shadow-lg shadow-coral-500/30">✓ Create Tenant</button>
        <a href="{{ route('owner.tenants.index') }}" class="px-8 py-4 border border-ink-200 rounded-xl font-bold">Cancel</a>
    </div>
</form>

<script>
(function () {
    const propertySelect   = document.getElementById('propertySelect');
    const bedSelect        = document.getElementById('bedSelect');
    const bedHint           = document.getElementById('bedHint');
    const monthlyRentInput = document.getElementById('monthlyRentInput');
    const roomNumberInput  = document.getElementById('roomNumberInput');
    const bedNumberInput   = document.getElementById('bedNumberInput');

    const bedDropdownWrap   = document.getElementById('bedDropdownWrap');
    const manualEntryWrap   = document.getElementById('manualEntryWrap');
    const manualEntryToggle = document.getElementById('manualEntryToggle');
    const dropdownEntryToggle = document.getElementById('dropdownEntryToggle');

    // Route template with placeholder — Laravel route() needs a real id,
    // so we generate it with a dummy value and swap it at runtime.
    const vacantBedsUrlTemplate = "{{ route('owner.tenants.vacant-beds', ['property' => '__PROP_ID__']) }}";

    propertySelect.addEventListener('change', function () {
        const propertyId = this.value;

        bedSelect.innerHTML = '<option value="">Loading...</option>';
        bedSelect.disabled = true;
        bedHint.textContent = '';

        if (!propertyId) {
            bedSelect.innerHTML = '<option value="">— Select property first —</option>';
            return;
        }

        const url = vacantBedsUrlTemplate.replace('__PROP_ID__', propertyId)@if($booking ?? null) + '?booking={{ $booking->id }}'@endif;

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(res => { if (!res.ok) { throw new Error('HTTP ' + res.status); } return res.json(); })
            .then(beds => {
                if (!beds.length) {
                    bedSelect.innerHTML = '<option value="">No vacant beds — set up rooms first</option>';
                    bedHint.textContent = 'Is property mein koi vacant bed nahi mili. Rooms & Beds section se pehle room/bed banao, ya niche "Enter manually" use karo.';
                    return;
                }

                let html = '<option value="">— Select a vacant bed —</option>';
                beds.forEach(bed => {
                    html += `<option value="${bed.id}" data-rent="${bed.monthly_rent ?? ''}">${bed.label}</option>`;
                });
                bedSelect.innerHTML = html;
                bedSelect.disabled = false;
                bedHint.textContent = beds.length + ' vacant bed(s) available.';
            })
            .catch(() => {
                bedSelect.innerHTML = '<option value="">Error loading beds — try again</option>';
                bedHint.textContent = 'Kuch gadbad ho gayi. Page refresh karke dobara try karo.';
            });
    });

    // Auto-fill rent when a bed is selected
    bedSelect.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        const rent = selected ? selected.getAttribute('data-rent') : '';
        if (rent) {
            monthlyRentInput.value = rent;
        }
    });

    // Toggle: dropdown mode -> manual entry mode
    manualEntryToggle.addEventListener('click', function () {
        bedDropdownWrap.classList.add('hidden');
        manualEntryWrap.classList.remove('hidden');
        bedSelect.value = ''; // clear bed_id so backend doesn't get stale value
    });

    // Toggle: manual entry mode -> dropdown mode
    dropdownEntryToggle.addEventListener('click', function () {
        manualEntryWrap.classList.add('hidden');
        bedDropdownWrap.classList.remove('hidden');
        roomNumberInput.value = '';
        bedNumberInput.value = '';
    });
    
})();

    // Advance rent auto-calculate
    const advanceMonthsSelect = document.getElementById('advanceMonthsSelect');
    const advanceAmountInput = document.getElementById('advanceAmountInput');

    const advanceFields = document.getElementById('advanceFields');
    const advanceCollectedInput = document.getElementById('advanceCollectedInput');
    const advancePending = document.getElementById('advancePending');

    function showAdvancePending() {
        const total = parseFloat(advanceAmountInput.value) || 0;
        const got = parseFloat(advanceCollectedInput.value) || 0;
        const left = Math.max(0, total - got);
        advancePending.textContent = got > total
            ? 'Paid is more than the advance'
            : (total > 0 && left === 0 ? 'Fully paid ✓' : 'Pending: ₹' + left.toLocaleString('en-IN'));
        advancePending.className = 'text-sm font-bold px-2 py-3 ' + (got > total || left > 0 ? 'text-rose-600' : (total > 0 ? 'text-emerald-700' : 'text-ink-900/50'));
    }

    function recalcAdvance() {
        const months = parseInt(advanceMonthsSelect.value) || 0;
        const rent = parseFloat(monthlyRentInput.value) || 0;
        if (months > 0 && rent > 0) {
            advanceAmountInput.value = months * rent;
        }
        showAdvancePending();
    }

    function toggleAdvance() {
        const without = document.querySelector('.advance-mode:checked').value === 'without';
        advanceFields.classList.toggle('hidden', without);
        if (without) { advanceAmountInput.value = ''; advanceCollectedInput.value = ''; }
        else { recalcAdvance(); }
    }

    document.querySelectorAll('.advance-mode').forEach(r => r.addEventListener('change', toggleAdvance));
    advanceMonthsSelect.addEventListener('change', recalcAdvance);
    monthlyRentInput.addEventListener('input', () => { if (document.querySelector('.advance-mode:checked').value === 'with') recalcAdvance(); });
    advanceAmountInput.addEventListener('input', showAdvancePending);
    advanceCollectedInput.addEventListener('input', showAdvancePending);
    toggleAdvance();

    // Lock-in: the months list shows only for 'With lock-in'
    (function () {
        const sel = document.getElementById('lockInMonths');
        document.querySelectorAll('.lockin-mode').forEach(r => r.addEventListener('change', function () {
            const on = document.querySelector('.lockin-mode:checked').value === 'with';
            sel.classList.toggle('hidden', !on);
            sel.disabled = !on;
        }));
    })();

    // Notice period: the choice (months or typed days) shows only for 'With notice period'
    (function () {
        const unit = document.getElementById('noticeUnit');
        const fields = document.getElementById('noticeFields');
        function sync() {
            const on = document.querySelector('.notice-mode:checked').value === 'with';
            fields.classList.toggle('hidden', !on);
            document.getElementById('noticeWithLine').classList.toggle('hidden', !on);
            document.getElementById('noticeWithoutLine').classList.toggle('hidden', on);
            const days = unit.value === 'days';
            document.getElementById('noticeMonthsWrap').classList.toggle('hidden', days);
            document.getElementById('noticeDaysWrap').classList.toggle('hidden', !days);
        }
        document.querySelectorAll('.notice-mode').forEach(r => r.addEventListener('change', sync));
        unit.addEventListener('change', sync);
        sync();
    })();

    // Signatures: drawn with a finger, stylus or mouse on a canvas; sent as a PNG (empty pad = nothing sent)
    (function () {
        const pads = {};
        document.querySelectorAll('.sig-pad').forEach(function (canvas) {
            const who = canvas.dataset.for;
            const input = document.getElementById(who + 'SignatureInput');
            const hint = document.querySelector('.sig-hint[data-for="' + who + '"]');
            const ctx = canvas.getContext('2d');
            let drawing = false, drawn = false, last = null;

            function fit() {
                const ratio = window.devicePixelRatio || 1;
                const box = canvas.getBoundingClientRect();
                if (!box.width) return;
                const keep = drawn ? canvas.toDataURL() : null;
                canvas.width = Math.round(box.width * ratio);
                canvas.height = Math.round(box.height * ratio);
                ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
                ctx.lineWidth = 2.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111';
                if (keep) { const img = new Image(); img.onload = () => ctx.drawImage(img, 0, 0, box.width, box.height); img.src = keep; }
            }
            function pos(e) { const r = canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
            function save() { input.value = drawn ? canvas.toDataURL('image/png') : ''; }

            canvas.addEventListener('pointerdown', function (e) {
                e.preventDefault(); canvas.setPointerCapture(e.pointerId);
                drawing = true; last = pos(e);
                ctx.beginPath(); ctx.arc(last.x, last.y, 1.2, 0, Math.PI * 2); ctx.fillStyle = '#111'; ctx.fill();
            });
            canvas.addEventListener('pointermove', function (e) {
                if (!drawing) return;
                e.preventDefault();
                const p = pos(e);
                ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.lineTo(p.x, p.y); ctx.stroke();
                last = p; drawn = true;
            });
            function end() { if (!drawing) return; drawing = false; if (drawn) { save(); if (hint) hint.textContent = 'Signed ✓'; } }
            canvas.addEventListener('pointerup', end);
            canvas.addEventListener('pointercancel', end);

            pads[who] = function clear() {
                const box = canvas.getBoundingClientRect();
                ctx.clearRect(0, 0, box.width, box.height);
                drawn = false; input.value = '';
                if (hint) hint.textContent = 'Sign inside the box';
            };
            fit();
            window.addEventListener('resize', fit);
        });
        document.querySelectorAll('.sig-clear').forEach(b => b.addEventListener('click', () => pads[b.dataset.for] && pads[b.dataset.for]()));
    })();

    // Tenant photo: a live camera shot, or a file picked by hand (max 10 MB). Either way it ends up in the one hidden
    // file input that is sent with the form, and the green tick plays when the photo is in.
    (function () {
        const MAX = 10 * 1024 * 1024;
        const out = document.getElementById('tenantPhotoInput');
        const live = document.getElementById('photoLive');
        const upload = document.getElementById('photoUpload');
        const video = document.getElementById('photoVideo');
        const shot = document.getElementById('photoShot');
        const idle = document.getElementById('photoIdle');
        const idleText = document.getElementById('photoIdleText');
        const done = document.getElementById('photoDone');
        const badge = document.getElementById('photoBadge');
        const openBtn = document.getElementById('photoOpenBtn');
        const snapBtn = document.getElementById('photoSnapBtn');
        const retakeBtn = document.getElementById('photoRetakeBtn');
        const manual = document.getElementById('photoManualInput');
        const chooseText = document.getElementById('photoChooseText');
        const msg = document.getElementById('photoMsg');
        let stream = null, doneTimer = null;

        function say(text, bad) {
            msg.textContent = text || '';
            msg.className = 'text-sm min-h-[1.25rem] font-semibold ' + (bad ? 'text-rose-600' : 'text-emerald-700');
        }
        function setFile(file) {
            const dt = new DataTransfer();
            if (file) dt.items.add(file);
            out.files = dt.files;
        }
        function stopCamera() {
            if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
            video.classList.add('hidden');
        }
        // the animated green circle and tick over the photo, then a small tick badge stays on it
        function playDone() {
            clearTimeout(doneTimer);
            done.classList.remove('hidden'); done.classList.add('flex');
            done.classList.remove('pz-done'); void done.offsetWidth; done.classList.add('pz-done');
            badge.classList.remove('hidden'); badge.classList.add('flex');
            doneTimer = setTimeout(() => { done.classList.add('hidden'); done.classList.remove('flex', 'pz-done'); }, 2600);
        }
        function clearDone() {
            clearTimeout(doneTimer);
            done.classList.add('hidden'); done.classList.remove('flex', 'pz-done');
            badge.classList.add('hidden'); badge.classList.remove('flex');
        }
        function showPhoto(src) {
            shot.src = src; shot.classList.remove('hidden'); idle.classList.add('hidden');
            playDone();
        }
        function clearPhoto(text) {
            setFile(null); clearDone();
            shot.classList.add('hidden'); shot.removeAttribute('src');
            idle.classList.remove('hidden'); idleText.textContent = text || 'No photo yet';
        }
        function resetLive() {
            stopCamera(); clearPhoto('Camera is off');
            openBtn.classList.remove('hidden'); snapBtn.classList.add('hidden'); retakeBtn.classList.add('hidden');
        }

        document.querySelectorAll('.photo-mode').forEach(r => r.addEventListener('change', function () {
            const isLive = document.querySelector('.photo-mode:checked').value === 'live';
            live.classList.toggle('hidden', !isLive);
            upload.classList.toggle('hidden', isLive);
            say(''); resetLive(); manual.value = ''; chooseText.textContent = 'Choose photo';
            if (!isLive) idleText.textContent = 'No photo yet';
        }));

        openBtn.addEventListener('click', async function () {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                say('This browser cannot open the camera here. Use Upload instead.', true); return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false });
            } catch (e) {
                say('Camera is blocked or not found. Allow the camera for this site, or use Upload.', true); return;
            }
            video.srcObject = stream;
            video.classList.remove('hidden'); idle.classList.add('hidden');
            openBtn.classList.add('hidden'); snapBtn.classList.remove('hidden');
            say('');
        });

        snapBtn.addEventListener('click', function () {
            if (!video.videoWidth) { say('The camera is still starting, try again in a second.', true); return; }
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth; canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            canvas.toBlob(function (blob) {
                if (!blob) { say('Could not take the photo. Try again.', true); return; }
                setFile(new File([blob], 'tenant-live-photo.jpg', { type: 'image/jpeg' }));
                stopCamera();
                showPhoto(URL.createObjectURL(blob));
                snapBtn.classList.add('hidden'); retakeBtn.classList.remove('hidden');
                say('Photo added');
            }, 'image/jpeg', 0.9);
        });

        retakeBtn.addEventListener('click', function () {
            clearPhoto('Camera is off'); retakeBtn.classList.add('hidden'); say('');
            openBtn.click();
        });

        manual.addEventListener('change', function () {
            const f = manual.files[0];
            if (!f) { clearPhoto(); chooseText.textContent = 'Choose photo'; say(''); return; }
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { manual.value = ''; clearPhoto(); chooseText.textContent = 'Choose photo'; say('Please choose a JPG, PNG or WEBP photo.', true); return; }
            if (f.size > MAX) { manual.value = ''; clearPhoto(); chooseText.textContent = 'Choose photo'; say('This photo is ' + (f.size / 1048576).toFixed(1) + ' MB. The limit is 10 MB.', true); return; }
            setFile(f);
            showPhoto(URL.createObjectURL(f));
            chooseText.textContent = 'Change photo';
            say('Photo added');
        });

        window.addEventListener('pagehide', stopCamera);
    })();

    // Security deposit: amount, what the tenant has paid, and what is still pending; hidden for "without security"
    (function () {
        const fields = document.getElementById('depositFields');
        const amount = document.getElementById('securityDepositInput');
        const paid = document.getElementById('depositPaidInput');
        const pending = document.getElementById('depositPending');
        const modes = document.querySelectorAll('.deposit-mode');
        function update() {
            const without = document.querySelector('.deposit-mode:checked').value === 'without';
            fields.classList.toggle('hidden', without);
            if (without) { amount.value = ''; paid.value = ''; }
            const total = parseFloat(amount.value) || 0;
            const got = parseFloat(paid.value) || 0;
            const left = Math.max(0, total - got);
            pending.textContent = got > total
                ? 'Paid is more than the deposit'
                : (total > 0 && left === 0 ? 'Fully paid ✓' : 'Pending: ₹' + left.toLocaleString('en-IN'));
            pending.className = 'text-sm font-bold px-4 py-3 ' + (got > total ? 'text-rose-600' : (total > 0 && left === 0 ? 'text-emerald-700' : (left > 0 ? 'text-rose-600' : 'text-ink-900/50')));
        }
        modes.forEach(m => m.addEventListener('change', update));
        amount.addEventListener('input', update);
        paid.addEventListener('input', update);
        update();
    })();

    // ---- Aadhaar auto-KYC through DigiLocker: the tenant opens a link on their own phone ----
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

        const startBtn = document.getElementById('aadhaarStartBtn');
        const step0 = document.getElementById('aadhaarStep0');
        const stepLink = document.getElementById('aadhaarStepLink');
        const linkInput = document.getElementById('aadhaarLink');
        const copyBtn = document.getElementById('aadhaarCopyBtn');
        const waBtn = document.getElementById('aadhaarWaBtn');
        const openBtn = document.getElementById('aadhaarOpenBtn');
        const status = document.getElementById('aadhaarStatus');
        const badge = document.getElementById('aadhaarVerifiedBadge');

        let timer = null;
        let giveUpAt = 0;

        function setStatus(msg, ok) {
            status.textContent = msg;
            status.className = 'text-xs mt-2 ' + (ok ? 'text-emerald-600' : 'text-rose-600');
        }

        function post(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(body),
            }).then(r => r.json());
        }

        function stopPolling() {
            if (timer) { clearInterval(timer); timer = null; }
        }

        function resetToStart(msg) {
            stopPolling();
            stepLink.classList.add('hidden');
            step0.classList.remove('hidden');
            startBtn.disabled = false;
            startBtn.textContent = 'Start Aadhaar Verification';
            if (msg) setStatus(msg, false);
        }

        function fill(data) {
            document.querySelector('[name="name"]').value = data.name || '';
            document.querySelector('[name="dob"]').value = data.dob || '';
            if (data.gender) document.querySelector('[name="gender"]').value = data.gender;
            document.querySelector('[name="address_line"]').value = data.address || '';
            if (data.city) document.querySelector('[name="city"]').value = data.city;
            if (data.state) document.querySelector('[name="state"]').value = data.state;
            if (data.pincode) document.querySelector('[name="pincode"]').value = data.pincode;

            document.getElementById('aadhaarVerifiedInput').value = '1';
            document.getElementById('aadhaarMaskedInput').value = 'XXXX-XXXX-' + (data.aadhaar_last4 || '');
            document.getElementById('aadhaarNameInput').value = data.name || '';

            const kycCheckbox = document.getElementById('kycCheckbox');
            if (kycCheckbox) kycCheckbox.checked = true;

            stepLink.classList.add('hidden');
            status.textContent = '';
            badge.classList.remove('hidden');
        }

        function poll() {
            if (Date.now() > giveUpAt) {
                return resetToStart('This took too long and the link expired. Press Start again.');
            }
            post('{{ route("owner.tenants.aadhaar.verifycaptcha") }}', {})
                .then(d => {
                    if (!d.success) { return resetToStart(d.message || 'Verification failed.'); }
                    if (d.pending) { return; }
                    stopPolling();
                    fill(d.data);
                })
                .catch(() => { /* a hiccup in the network: try again on the next tick */ });
        }

        startBtn.addEventListener('click', function () {
            startBtn.disabled = true;
            startBtn.textContent = 'Loading...';
            setStatus('', true);

            post('{{ route("owner.tenants.aadhaar.start") }}', {})
                .then(d => {
                    if (!d.success) {
                        startBtn.disabled = false;
                        startBtn.textContent = 'Start Aadhaar Verification';
                        setStatus(d.message || 'Could not start verification.', false);
                        return;
                    }

                    linkInput.value = d.url;
                    openBtn.href = d.url;
                    const phone = (document.querySelector('[name="phone"]')?.value || '').replace(/\D/g, '').slice(-10);
                    const text = encodeURIComponent('Pizi: open this link to verify your Aadhaar and tap Allow: ' + d.url);
                    waBtn.href = 'https://wa.me/' + (phone.length === 10 ? '91' + phone : '') + '?text=' + text;

                    step0.classList.add('hidden');
                    stepLink.classList.remove('hidden');
                    giveUpAt = Date.now() + 10 * 60 * 1000;
                    stopPolling();
                    timer = setInterval(poll, 3000);
                })
                .catch(() => {
                    startBtn.disabled = false;
                    startBtn.textContent = 'Start Aadhaar Verification';
                    setStatus('Something went wrong. Please try again.', false);
                });
        });

        copyBtn.addEventListener('click', function () {
            linkInput.select();
            try { navigator.clipboard.writeText(linkInput.value); } catch (e) { document.execCommand('copy'); }
            copyBtn.textContent = 'Copied';
            setTimeout(() => { copyBtn.textContent = 'Copy link'; }, 1500);
        });
    })();

    // ---- Police verification: Yes shows the upload box, No shows the "pending" note ----
    (function () {
        const radios = document.querySelectorAll('input[name="police_verification"]');
        const fileBox = document.getElementById('policeFileBox');
        const note = document.getElementById('policePendingNote');
        function sync() {
            const yes = document.querySelector('input[name="police_verification"]:checked')?.value === 'yes';
            fileBox.classList.toggle('hidden', !yes);
            note.classList.toggle('hidden', yes);
        }
        radios.forEach(r => r.addEventListener('change', sync));
        sync();
    })();
</script>

@include('owner.tenants._form-validation')

@if($booking ?? null)
@php
    $bk = $booking;
    $moveIn = $bk->check_in_date->isFuture() ? $bk->check_in_date : now();
    $fill = [
        'property_id' => $bk->property_id,
        'bed_id' => $bk->bed_id,
        'room_number' => $bk->room_number,
        'bed_number' => $bk->bed_number,
        'name' => $bk->name,
        'phone' => $bk->phone,
        'email' => $bk->email,
        'monthly_rent' => $bk->monthly_rent ? (int) round($bk->monthly_rent) : null,
        'security_deposit' => $bk->security_deposit ? (int) round($bk->security_deposit) : null,
        'deposit_paid' => $bk->paid_for === 'deposit' && $bk->amount_paid > 0 ? (int) round($bk->amount_paid) : null,
        'advance_paid' => $bk->paid_for === 'rent' && $bk->amount_paid > 0 ? (int) round($bk->amount_paid) : null,
        'move_in_date' => $moveIn->format('Y-m-d'),
    ];
@endphp
<script>
// Check-in from a booking: fill the form with what the tenant gave when booking
(function () {
    const f = @json($fill);
    const set = (name, value) => { const el = document.querySelector('#tenantForm [name="' + name + '"]'); if (el && value !== null && value !== undefined && value !== '') { el.value = value; el.dispatchEvent(new Event('input', { bubbles: true })); } };
    const pick = (name, value) => { const r = document.querySelector('#tenantForm input[name="' + name + '"][value="' + value + '"]'); if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); } };

    set('name', f.name); set('phone', f.phone); set('email', f.email); set('move_in_date', f.move_in_date);

    // money: security (or without), what was paid towards it, or the first month's rent as advance
    if (f.security_deposit) { pick('deposit_mode', 'with'); set('security_deposit', f.security_deposit); set('security_deposit_paid', f.deposit_paid ?? 0); }
    else { pick('deposit_mode', 'without'); }
    if (f.advance_paid) {
        pick('advance_mode', 'with');
        const months = document.getElementById('advanceMonthsSelect'); if (months) { months.value = '1'; months.dispatchEvent(new Event('change', { bubbles: true })); }
    }

    // the PG, then the kept bed once the beds list has loaded (or the room typed by hand)
    const prop = document.getElementById('propertySelect');
    prop.value = f.property_id; prop.dispatchEvent(new Event('change'));
    const bed = document.getElementById('bedSelect');
    let tries = 0;
    const wait = setInterval(function () {
        tries++;
        const ready = !bed.disabled && bed.options.length > 0;
        if (ready || tries > 50) {
            clearInterval(wait);
            if (f.bed_id && bed.querySelector('option[value="' + f.bed_id + '"]')) { bed.value = String(f.bed_id); bed.dispatchEvent(new Event('change')); }
            else if (f.room_number) { document.getElementById('manualEntryToggle')?.click(); set('room_number', f.room_number); set('bed_number', f.bed_number); }
            // the agreed rent wins over the bed's list price
            set('monthly_rent', f.monthly_rent);
            if (f.advance_paid) { set('advance_rent_amount', f.monthly_rent); set('advance_rent_collected', f.advance_paid); }
        }
    }, 100);
})();
</script>
@endif

@endsection