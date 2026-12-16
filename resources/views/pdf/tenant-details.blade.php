<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Tenant details - {{ $tenant->name }}</title>
<style>
    @page { margin: 20mm 15mm 16mm 15mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1b2433; line-height: 1.45; }
    .head { border-bottom: 2px solid #0f3d5e; padding-bottom: 10px; margin-bottom: 12px; }
    .brand { font-size: 20px; font-weight: bold; color: #0f3d5e; }
    .copy { float: right; font-size: 10px; font-weight: bold; color: #ffffff; background: {{ $forOwner ? '#0f3d5e' : '#2f7d5b' }}; padding: 4px 10px; border-radius: 10px; }
    h1 { font-size: 17px; margin: 6px 0 2px 0; }
    .muted { color: #667085; }
    h2 { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #0f3d5e; margin: 15px 0 5px 0; border-bottom: 1px solid #d9dee7; padding-bottom: 3px; page-break-after: avoid; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 4px 6px; vertical-align: top; border-bottom: 1px solid #eef0f4; }
    td.k { width: 36%; color: #667085; }
    td.v { font-weight: bold; }
    .pill { display: inline-block; padding: 2px 8px; border-radius: 8px; font-size: 9.5px; font-weight: bold; }
    .good { background: #dcf3e8; color: #1c6b46; }
    .warn { background: #fdecc8; color: #8a5a00; }
    .bad { background: #fbd9d9; color: #9b1c1c; }
    .mute { background: #e9ecf1; color: #4b5563; }
    .red { color: #b42318; }
    .green { color: #1c6b46; }
    .note { background: #f6f8fb; border: 1px solid #e1e6ee; border-radius: 6px; padding: 8px 10px; margin-top: 6px; white-space: pre-line; }
    .pending { background: #fff7e6; border: 1px solid #f3d9a4; border-radius: 6px; padding: 8px 10px; margin-top: 8px; color: #7a4d00; }
    .foot { margin-top: 20px; border-top: 1px solid #d9dee7; padding-top: 8px; font-size: 9.5px; color: #667085; }
    .app { margin-top: 14px; background: #eef6f1; border: 1px solid #cfe6d9; border-radius: 6px; padding: 9px 12px; }
    .photo { width: 92px; height: 112px; object-fit: cover; border: 1px solid #d9dee7; border-radius: 6px; }
    .nophoto { width: 92px; height: 112px; border: 1px dashed #c7cdd8; border-radius: 6px; text-align: center; color: #98a2b3; font-size: 9px; padding-top: 48px; box-sizing: border-box; }
    .sigbox { height: 78px; border: 1px solid #d9dee7; border-radius: 6px; text-align: center; padding: 4px; }
    .sigbox img { max-height: 70px; max-width: 100%; }
    .sigcap { text-align: center; color: #667085; font-size: 9.5px; margin-top: 3px; }
    .nosig { color: #98a2b3; font-size: 9px; padding-top: 30px; }
    .keep { page-break-inside: avoid; }
</style>
</head>
<body>
@php
    $show = fn ($x) => filled($x) ? e($x) : '-';
    $date = function ($x) {
        if (empty($x)) return null;
        try { return \Carbon\Carbon::parse($x)->format('d M Y'); } catch (\Throwable $e) { return (string) $x; }
    };
    $money = fn ($x) => $x !== null && $x !== '' ? 'Rs. ' . number_format((float) $x) : null;
    $kyc = $tenant->kyc_status ?: 'pending';
    $police = $tenant->police_verification_status ?: 'pending';
    $aadhaarOk = !empty($tenant->aadhaar_verified_at);
    $agreementOk = !empty($tenant->agreement_signed_at);
    $pill = fn (string $text, string $tone) => '<span class="pill ' . $tone . '">' . e($text) . '</span>';
    $docLabels = [
        'aadhaar_front' => 'Aadhaar (front)', 'aadhaar_back' => 'Aadhaar (back)', 'pan' => 'PAN card', 'photo' => 'Photo',
        'id_card' => 'College / office ID', 'employment_id' => 'Employment ID', 'student_id' => 'Student ID',
        'address_proof' => 'Address proof', 'police_verification' => 'Police verification',
        'tenant_signature' => 'Tenant signature', 'owner_signature' => 'Owner signature', 'other' => 'Other',
    ];
    $email = $tenant->email && !str_ends_with($tenant->email, '@temp.pizi.in') ? $tenant->email : null;
    $pg = $tenant->property;
    $pgPlace = collect([$pg?->locality?->name, $pg?->city?->name])->filter()->implode(', ');

    $deposit = (float) $tenant->security_deposit;
    $depositPaid = $tenant->security_deposit_paid !== null ? (float) $tenant->security_deposit_paid : null;
    $depositLeft = $depositPaid !== null ? max(0, $deposit - $depositPaid) : null;
    $lockEnds = $tenant->lockInEndsOn();
    $pendingItems = $tenant->pendingItems();
    $signed = $photo || $tenantSignature || $ownerSignature;
@endphp

<div class="head">
    <span class="copy">{{ $forOwner ? 'OWNER COPY' : 'TENANT COPY' }}</span>
    <div class="brand">Pizi</div>
    <table style="margin-top:6px">
        <tr>
            <td style="border:0; padding:0; width:104px;">
                @if($photo)<img class="photo" src="{{ $photo }}" alt="Tenant photo">@else<div class="nophoto">No photo</div>@endif
            </td>
            <td style="border:0; padding:0 0 0 6px;">
                <h1>{{ $tenant->name }}</h1>
                <div class="muted">
                    {{ $tenant->phone }}@if($email) &middot; {{ $email }}@endif<br>
                    {{ $pg?->name }}@if($pgPlace), {{ $pgPlace }}@endif<br>
                    @if($tenant->room_number || $tenant->bed_number)Room {{ trim(($tenant->room_number ?? '') . ($tenant->bed_number ? ' / bed ' . $tenant->bed_number : '')) }}<br>@endif
                    Prepared on {{ now()->format('d M Y') }}
                </div>
                <div style="margin-top:6px">
                    {!! $pill('KYC ' . ucfirst($kyc), $kyc === 'approved' ? 'good' : ($kyc === 'rejected' ? 'bad' : 'warn')) !!}
                    {!! $pill($aadhaarOk ? 'Aadhaar verified' : 'Aadhaar not verified', $aadhaarOk ? 'good' : 'mute') !!}
                    {!! $pill($police === 'done' ? 'Police verification done' : 'Police verification pending', $police === 'done' ? 'good' : 'warn') !!}
                </div>
            </td>
        </tr>
    </table>
</div>

@if(count($pendingItems))
    <div class="pending">
        <b>Still pending from the tenant:</b>
        @foreach($pendingItems as $item){{ $loop->first ? '' : ' &middot; ' }} {{ $item['label'] }} {{ $money($item['amount']) }}@endforeach
    </div>
@endif

<h2>Personal details</h2>
<table>
    <tr><td class="k">Full name</td><td class="v">{!! $show($tenant->name) !!}</td></tr>
    <tr><td class="k">Phone</td><td class="v">{!! $show($tenant->phone) !!}</td></tr>
    <tr><td class="k">Email</td><td class="v">{!! $show($email) !!}</td></tr>
    <tr><td class="k">Date of birth</td><td class="v">{!! $show($date($tenant->dob)) !!}</td></tr>
    <tr><td class="k">Gender</td><td class="v">{!! $show($tenant->gender ? ucfirst($tenant->gender) : null) !!}</td></tr>
    <tr><td class="k">Occupation</td><td class="v">{!! $show($tenant->occupation) !!}</td></tr>
    <tr><td class="k">Company / college</td><td class="v">{!! $show($tenant->company_college) !!}</td></tr>
</table>

<h2>Address</h2>
<table>
    <tr><td class="k">Address</td><td class="v">{!! $show($tenant->address_line) !!}</td></tr>
    <tr><td class="k">City</td><td class="v">{!! $show($tenant->city) !!}</td></tr>
    <tr><td class="k">State</td><td class="v">{!! $show($tenant->state) !!}</td></tr>
    <tr><td class="k">Pincode</td><td class="v">{!! $show($tenant->pincode) !!}</td></tr>
</table>

<h2>Emergency contact</h2>
<table>
    <tr><td class="k">Name</td><td class="v">{!! $show($tenant->emergency_name) !!}</td></tr>
    <tr><td class="k">Phone</td><td class="v">{!! $show($tenant->emergency_phone) !!}</td></tr>
    <tr><td class="k">Relation</td><td class="v">{!! $show($tenant->emergency_relation) !!}</td></tr>
</table>

<h2>Stay</h2>
<table>
    <tr><td class="k">PG</td><td class="v">{!! $show($pg?->name) !!}</td></tr>
    <tr><td class="k">Room / bed</td><td class="v">{!! $show(trim(($tenant->room_number ?? '') . ($tenant->bed_number ? ' / ' . $tenant->bed_number : ''))) !!}</td></tr>
    <tr><td class="k">Monthly rent</td><td class="v">{!! $show($money($tenant->monthly_rent)) !!}</td></tr>
    <tr><td class="k">Move-in date</td><td class="v">{!! $show($date($tenant->move_in_date)) !!}</td></tr>
    <tr><td class="k">Lock-in period</td><td class="v">
        @if($tenant->lock_in_months)
            {{ $tenant->lock_in_months }} {{ $tenant->lock_in_months === 1 ? 'month' : 'months' }}@if($lockEnds) (until {{ $lockEnds->format('d M Y') }})@endif
        @else
            None
        @endif
    </td></tr>
    @if($tenant->lock_in_months)
        <tr><td class="k"></td><td class="muted">If the tenant leaves before the lock-in ends, the security deposit is not returned.</td></tr>
    @endif
    <tr><td class="k">Notice period</td><td class="v">{{ $tenant->noticePeriodLabel() ?? 'None' }}</td></tr>
    @if(filled($tenant->notice_remark))
        <tr><td class="k"></td><td class="muted">{{ $tenant->notice_remark }}</td></tr>
    @endif
    <tr><td class="k">Status</td><td class="v">{!! $show(ucfirst(str_replace('_', ' ', (string) $tenant->status))) !!}</td></tr>
    @if(!empty($tenant->move_out_date))
        <tr><td class="k">Move-out date</td><td class="v">{!! $show($date($tenant->move_out_date)) !!}</td></tr>
    @endif
</table>
@if($forOwner && filled($tenant->notes))
    <div class="note">{{ $tenant->notes }}</div>
@endif

<h2>Security deposit</h2>
<table>
    @if($deposit > 0)
        <tr><td class="k">Type</td><td class="v">With security deposit</td></tr>
        <tr><td class="k">Security deposit</td><td class="v">{!! $show($money($deposit)) !!}</td></tr>
        @if($depositPaid !== null)
            <tr><td class="k">Paid by tenant so far</td><td class="v green">{!! $show($money($depositPaid)) !!}</td></tr>
            <tr><td class="k">Pending</td><td class="v {{ $depositLeft > 0 ? 'red' : 'green' }}">{{ $depositLeft > 0 ? $money($depositLeft) : 'Fully paid' }}</td></tr>
        @else
            <tr><td class="k">Paid so far</td><td class="v muted">Not recorded</td></tr>
        @endif
    @else
        <tr><td class="k">Type</td><td class="v">Without security deposit</td></tr>
    @endif
</table>

<h2>Advance rent</h2>
<table>
    @if($advance)
        @php $advLeft = max(0, (float) $advance->due_amount); @endphp
        <tr><td class="k">Type</td><td class="v">With advance rent</td></tr>
        @if($advanceMonths)<tr><td class="k">Months paid in advance</td><td class="v">{{ $advanceMonths }} {{ $advanceMonths === 1 ? 'month' : 'months' }}</td></tr>@endif
        <tr><td class="k">Advance amount</td><td class="v">{!! $show($money($advance->total_amount)) !!}</td></tr>
        <tr><td class="k">Paid by tenant so far</td><td class="v green">{!! $show($money($advance->paid_amount)) !!}</td></tr>
        <tr><td class="k">Pending</td><td class="v {{ $advLeft > 0 ? 'red' : 'green' }}">{{ $advLeft > 0 ? $money($advLeft) : 'Fully paid' }}</td></tr>
    @else
        <tr><td class="k">Type</td><td class="v">Without advance rent</td></tr>
    @endif
</table>

<h2>Total received from tenant</h2>
<table>
    <tr><td class="k">Security deposit paid</td><td class="v">{{ $money($received['deposit']) }}</td></tr>
    <tr><td class="k">Advance rent paid</td><td class="v">{{ $money($received['advance']) }}</td></tr>
    <tr><td class="k">Rent &amp; other bills paid</td><td class="v">{{ $money($received['bills']) }}@if($received['bill_count']) <span class="muted">({{ $received['bill_count'] }} {{ $received['bill_count'] === 1 ? 'bill' : 'bills' }})</span>@endif</td></tr>
    <tr><td class="k"><b>Total received so far</b></td><td class="v green"><b>{{ $money($received['total']) }}</b></td></tr>
    <tr><td class="k">Still pending (all of the above)</td><td class="v {{ $received['pending'] > 0 ? 'red' : 'green' }}">{{ $received['pending'] > 0 ? $money($received['pending']) : 'Nothing pending' }}</td></tr>
</table>

<h2>Verification</h2>
<table>
    <tr><td class="k">KYC</td><td>{!! $pill(ucfirst($kyc), $kyc === 'approved' ? 'good' : ($kyc === 'rejected' ? 'bad' : 'warn')) !!}@if($kyc === 'rejected' && filled($tenant->kyc_remarks)) <span class="muted">{{ $tenant->kyc_remarks }}</span>@endif</td></tr>
    <tr><td class="k">Aadhaar</td><td>@if($aadhaarOk){{ $tenant->aadhaar_number_masked }}@if($tenant->aadhaar_name) &middot; {{ $tenant->aadhaar_name }}@endif {!! $pill('Verified ' . $date($tenant->aadhaar_verified_at), 'good') !!}@else{!! $pill('Not verified', 'mute') !!}@endif</td></tr>
    <tr><td class="k">Police verification</td><td>{!! $pill($police === 'done' ? 'Done' : 'Pending', $police === 'done' ? 'good' : 'warn') !!}@if($police !== 'done') <span class="muted">until its document is uploaded</span>@endif</td></tr>
    <tr><td class="k">Rental agreement</td><td>@if($agreementOk){!! $pill('Signed ' . $date($tenant->agreement_signed_at), 'good') !!}@elseif($tenantSignature && $ownerSignature){!! $pill('Signatures taken', 'good') !!}@else{!! $pill('Not signed', 'mute') !!}@endif</td></tr>
</table>

<h2>Documents</h2>
@php $docs = $tenant->documents->whereNotIn('document_type', ['tenant_signature', 'owner_signature']); @endphp
@if($docs->isEmpty())
    <p class="muted">No documents uploaded.@if($aadhaarOk) Aadhaar is verified, so none are needed.@endif</p>
@else
    <table>
        @foreach($docs as $doc)
            <tr><td class="k">{{ $docLabels[$doc->document_type] ?? 'Document' }}</td><td class="v">Uploaded {{ $date($doc->created_at) }}</td></tr>
        @endforeach
    </table>
@endif

<div class="keep">
    <h2>Signatures</h2>
    <table>
        <tr>
            <td style="border:0; width:50%; padding-right:10px;">
                <div class="sigbox">@if($tenantSignature)<img src="{{ $tenantSignature }}" alt="Tenant signature">@else<div class="nosig">Not signed</div>@endif</div>
                <div class="sigcap">Tenant signature</div>
            </td>
            <td style="border:0; width:50%; padding-left:10px;">
                <div class="sigbox">@if($ownerSignature)<img src="{{ $ownerSignature }}" alt="Owner signature">@else<div class="nosig">Not signed</div>@endif</div>
                <div class="sigcap">Owner signature</div>
            </td>
        </tr>
    </table>
</div>

@unless($forOwner)
    <div class="app">
        <b>Get the Pizi app</b><br>
        Pay your rent, see your bills, raise complaints and review your PG, and find new PGs, all in one app.<br>
        Download it from the Google Play Store: https://play.google.com/store/apps/details?id=com.pizi.india
    </div>
@endunless

<div class="foot">
    @if($forOwner)
        Owner copy, kept for your records. Only the last 4 digits of the Aadhaar are stored, never the full number.
    @else
        This sheet lists the details your PG owner has on record for you. If anything is wrong, please tell your PG owner.
    @endif
</div>
</body>
</html>
