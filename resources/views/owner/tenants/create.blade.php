@extends('layouts.dashboard')
@section('title', 'Add Tenant')
@section('content')

<div class="mb-6">
    <a href="{{ route('owner.tenants.index') }}" class="text-coral-500 font-bold">← Back to tenants</a>
    <h1 class="font-display font-black text-3xl mt-2">Add New Tenant</h1>
    <p class="text-ink-900/60 mt-1">Fill basic details. KYC documents can be uploaded next.</p>
</div>

<form method="POST" action="{{ route('owner.tenants.store') }}" class="space-y-5 max-w-4xl" id="tenantForm" enctype="multipart/form-data">
    @csrf

    <div class="bg-white p-6 rounded-2xl border border-ink-100">
        <h2 class="font-display font-bold text-lg mb-4"><i class="fa-solid fa-house fa-fw"></i> Property &amp; Room Assignment</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3">
                <label class="text-xs font-bold uppercase text-ink-900/60">Select PG *</label>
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
                <label class="text-xs font-bold uppercase text-ink-900/60">Monthly Rent (₹)</label>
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
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Move-in Date</label>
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
                <label class="text-xs font-bold uppercase text-ink-900/60">Full Name *</label>
                <input name="name" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            </div>
            <div>
                <label class="text-xs font-bold uppercase text-ink-900/60">Phone Number *</label>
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
        <h2 class="font-display font-bold text-lg mb-1"><i class="fa-solid fa-camera fa-fw"></i> Tenant Photo</h2>
        <p class="text-xs text-ink-900/50 mb-4">Take a live photo with the camera, or upload one (JPG, PNG or WEBP, up to 10 MB).</p>
        <div class="flex flex-wrap gap-3">
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="photo_mode" value="live" class="w-4 h-4 photo-mode" checked>
                <span class="font-bold text-sm">Live photo (camera)</span>
            </label>
            <label class="flex items-center gap-2 px-4 py-3 rounded-xl border border-ink-200 cursor-pointer">
                <input type="radio" name="photo_mode" value="upload" class="w-4 h-4 photo-mode">
                <span class="font-bold text-sm">Upload manually</span>
            </label>
        </div>

        {{-- the one file that is sent with the form, whichever way the photo was taken --}}
        <input type="file" name="tenant_photo" id="tenantPhotoInput" accept="image/jpeg,image/png,image/webp" class="hidden">

        <div id="photoLive" class="mt-4">
            <div class="relative w-full max-w-sm aspect-[4/3] bg-ink-950 rounded-2xl overflow-hidden">
                <video id="photoVideo" class="w-full h-full object-cover hidden" autoplay playsinline muted></video>
                <img id="photoShot" alt="Captured photo" class="w-full h-full object-cover hidden">
                <div id="photoIdle" class="absolute inset-0 flex items-center justify-center text-cream/70 text-sm px-6 text-center">Camera is off</div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" id="photoOpenBtn" class="px-5 py-2.5 bg-ink-900 text-white rounded-xl text-sm font-bold">Open camera</button>
                <button type="button" id="photoSnapBtn" class="hidden px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl text-sm font-bold">Take photo</button>
                <button type="button" id="photoRetakeBtn" class="hidden px-5 py-2.5 border border-ink-200 rounded-xl text-sm font-bold">Retake</button>
            </div>
        </div>

        <div id="photoUpload" class="hidden mt-4">
            <input type="file" id="photoManualInput" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
            <img id="photoManualPreview" alt="Selected photo" class="hidden mt-3 w-40 h-40 object-cover rounded-2xl border border-ink-200">
        </div>
        <p id="photoMsg" class="text-xs mt-3 h-4"></p>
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

        const url = vacantBedsUrlTemplate.replace('__PROP_ID__', propertyId);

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
    // file input that is sent with the form.
    (function () {
        const MAX = 10 * 1024 * 1024;
        const out = document.getElementById('tenantPhotoInput');
        const live = document.getElementById('photoLive');
        const upload = document.getElementById('photoUpload');
        const video = document.getElementById('photoVideo');
        const shot = document.getElementById('photoShot');
        const idle = document.getElementById('photoIdle');
        const openBtn = document.getElementById('photoOpenBtn');
        const snapBtn = document.getElementById('photoSnapBtn');
        const retakeBtn = document.getElementById('photoRetakeBtn');
        const manual = document.getElementById('photoManualInput');
        const manualPreview = document.getElementById('photoManualPreview');
        const msg = document.getElementById('photoMsg');
        let stream = null;

        function say(text, bad) { msg.textContent = text || ''; msg.className = 'text-xs mt-3 h-4 font-semibold ' + (bad ? 'text-rose-600' : 'text-emerald-700'); }
        function setFile(file) {
            const dt = new DataTransfer();
            if (file) dt.items.add(file);
            out.files = dt.files;
        }
        function stopCamera() {
            if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
            video.classList.add('hidden');
        }
        function resetLive() {
            stopCamera();
            shot.classList.add('hidden'); shot.removeAttribute('src');
            idle.classList.remove('hidden'); idle.textContent = 'Camera is off';
            openBtn.classList.remove('hidden'); snapBtn.classList.add('hidden'); retakeBtn.classList.add('hidden');
        }

        document.querySelectorAll('.photo-mode').forEach(r => r.addEventListener('change', function () {
            const isLive = document.querySelector('.photo-mode:checked').value === 'live';
            live.classList.toggle('hidden', !isLive);
            upload.classList.toggle('hidden', isLive);
            setFile(null); say('');
            resetLive(); manual.value = ''; manualPreview.classList.add('hidden');
        }));

        openBtn.addEventListener('click', async function () {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                say('This browser cannot open the camera here. Choose "Upload manually" instead.', true); return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false });
            } catch (e) {
                say('Camera is blocked or not found. Allow the camera for this site, or choose "Upload manually".', true); return;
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
                shot.src = URL.createObjectURL(blob);
                shot.classList.remove('hidden');
                stopCamera();
                snapBtn.classList.add('hidden'); retakeBtn.classList.remove('hidden');
                say('Photo taken ✓');
            }, 'image/jpeg', 0.9);
        });

        retakeBtn.addEventListener('click', function () {
            setFile(null); shot.classList.add('hidden'); shot.removeAttribute('src');
            retakeBtn.classList.add('hidden'); say('');
            openBtn.click();
        });

        manual.addEventListener('change', function () {
            const f = manual.files[0];
            if (!f) { setFile(null); manualPreview.classList.add('hidden'); say(''); return; }
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { manual.value = ''; setFile(null); manualPreview.classList.add('hidden'); say('Please choose a JPG, PNG or WEBP photo.', true); return; }
            if (f.size > MAX) { manual.value = ''; setFile(null); manualPreview.classList.add('hidden'); say('This photo is ' + (f.size / 1048576).toFixed(1) + ' MB. The limit is 10 MB.', true); return; }
            setFile(f);
            manualPreview.src = URL.createObjectURL(f); manualPreview.classList.remove('hidden');
            say('Photo selected ✓');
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

@endsection