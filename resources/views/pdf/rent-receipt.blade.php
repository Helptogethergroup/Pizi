<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt - {{ $payment->receipt_number }}</title>
<style>
    @page { margin: 18mm 16mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111827; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; }
    .brand { font-size: 24px; font-weight: bold; letter-spacing: 1px; }
    .muted { color: #6b7280; }
    .label { font-size: 9px; text-transform: uppercase; letter-spacing: 0.6px; color: #6b7280; font-weight: bold; }
    .head td { padding-bottom: 10px; border-bottom: 2px solid #111827; vertical-align: top; }
    .big { font-size: 14px; font-weight: bold; }
    .amount { background: #ecfdf5; border: 1px solid #a7f3d0; padding: 12px 14px; margin-top: 16px; }
    .amount .num { font-size: 26px; font-weight: bold; color: #064e3b; }
    .pill { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 9.5px; font-weight: bold; }
    .ok { background: #059669; color: #fff; }
    .part { background: #fef3c7; color: #92400e; }
    .rows td { padding: 6px 2px; border-bottom: 1px solid #f1f2f4; }
    .box { border: 1px solid #f3d9a4; background: #fff7e6; padding: 8px 10px; margin-top: 14px; color: #7a4d00; }
    .note { background: #f3f4f6; padding: 8px 10px; margin-top: 14px; }
    .foot { margin-top: 26px; padding-top: 10px; border-top: 1px solid #e5e7eb; text-align: center; font-size: 9.5px; color: #6b7280; }
</style>
</head>
<body>
@php
    $bill = $payment->bill; $tenant = $payment->tenant; $due = (float) $bill->due_amount;
    $inr = fn ($n, $d = 0) => 'Rs. ' . number_format((float) $n, $d);
@endphp
<table class="head"><tr>
    <td>@if($logo)<img src="{{ $logo }}" alt="Pizi" style="height: 46px; width: auto;">@else<div class="brand">PIZI</div>@endif<div class="muted" style="font-size:9.5px; margin-top:2px">Live Better. Stay Smarter.</div></td>
    <td style="text-align:right"><div class="label">Rent receipt</div><div class="big" style="font-family: DejaVu Sans Mono, monospace">{{ $payment->receipt_number }}</div><div class="muted">{{ $payment->paid_at->format('d M Y, h:i A') }}</div></td>
</tr></table>

<table style="margin-top:16px"><tr>
    <td style="width:50%; vertical-align:top">
        <div class="label">Received from</div>
        <div class="big">{{ $tenant->name }}</div>
        <div class="muted">{{ $tenant->phone }}</div>
        @if($tenant->email)<div class="muted">{{ $tenant->email }}</div>@endif
        <div class="muted">{{ $bill->property?->name }}@if($tenant->room_number) - Room {{ $tenant->room_number }}@if($tenant->bed_number), Bed {{ $tenant->bed_number }}@endif @endif</div>
    </td>
    <td style="width:50%; vertical-align:top">
        <div class="label">Rent for</div>
        <div class="big">{{ $bill->month_label }}</div>
        <div class="muted">Bill {{ $bill->bill_number }}</div>
        <div class="muted">Due date {{ $bill->due_date->format('d M Y') }}</div>
    </td>
</tr></table>

<div class="amount">
    <table><tr>
        <td style="vertical-align:middle">
            <div class="label" style="color:#065f46">Amount paid</div>
            <div class="num">{{ $inr($payment->amount, 2) }}</div>
            <div style="color:#047857">by {{ ucwords(str_replace("_", " ", $payment->payment_method)) }}@if($payment->transaction_ref) - Ref {{ $payment->transaction_ref }}@endif</div>
        </td>
        <td style="text-align:right; vertical-align:middle">
            @if($due > 0)
                <span class="pill part">Part payment</span><div style="margin-top:6px">Still due <b style="color:#dc2626">{{ $inr($due) }}</b></div>
            @else
                <span class="pill ok">Fully paid</span>
            @endif
        </td>
    </tr></table>
</div>

<table class="rows" style="margin-top:14px">
    <tr><td class="muted">Bill amount</td><td style="text-align:right"><b>{{ $inr($bill->total_amount) }}</b></td></tr>
    <tr><td class="muted">Paid so far (all payments)</td><td style="text-align:right"><b style="color:#047857">{{ $inr($bill->paid_amount) }}</b></td></tr>
    <tr><td class="muted">Balance due</td><td style="text-align:right"><b style="color:{{ $due > 0 ? '#dc2626' : '#9ca3af' }}">{{ $inr($due) }}</b></td></tr>
    <tr><td class="muted">Received by</td><td style="text-align:right"><b>{{ $payment->receivedBy?->name ?? 'Owner' }}</b></td></tr>
</table>

@php $pendingItems = $tenant->pendingItems(); @endphp
@if($pendingItems)
    <div class="box">
        <div class="label" style="color:#92400e">Still pending from the tenant</div>
        <table style="margin-top:4px">@foreach($pendingItems as $item)<tr><td>{{ $item['label'] }}</td><td style="text-align:right"><b>{{ $inr($item['amount']) }}</b></td></tr>@endforeach</table>
    </div>
@endif
@if($payment->notes)<div class="note"><b>Note:</b> {{ $payment->notes }}</div>@endif

<div class="foot">This is a computer-generated receipt. No signature required.<br>Questions? contact@pizi.in<br><b style="color:#374151">Thank you for your payment!</b></div>
</body>
</html>
