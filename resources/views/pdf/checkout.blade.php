<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Checkout - {{ $c->tenant->name ?? 'Tenant' }}</title>
<style>
    @page { margin: 18mm 15mm 16mm 15mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1b2433; line-height: 1.45; }
    .head { border-bottom: 2px solid #0f3d5e; padding-bottom: 10px; margin-bottom: 12px; }
    .brand { font-size: 20px; font-weight: bold; color: #0f3d5e; }
    .tag { float: right; font-size: 10px; font-weight: bold; color: #fff; background: #0f3d5e; padding: 4px 10px; border-radius: 10px; }
    h1 { font-size: 17px; margin: 6px 0 2px 0; }
    .muted { color: #667085; }
    h2 { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #0f3d5e; margin: 15px 0 5px 0; border-bottom: 1px solid #d9dee7; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 4px 6px; vertical-align: top; border-bottom: 1px solid #eef0f4; }
    td.k { width: 36%; color: #667085; }
    td.v { font-weight: bold; }
    td.amt { text-align: right; font-weight: bold; white-space: nowrap; }
    tr.total td { border-top: 1.5px solid #1b2433; font-weight: bold; }
    .net { margin-top: 8px; padding: 9px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; }
    .net.in { background: #dcf3e8; color: #1c6b46; }
    .net.out { background: #fbd9d9; color: #9b1c1c; }
    .net.zero { background: #e9ecf1; color: #4b5563; }
    .pending { background: #fff7e6; border: 1px solid #f3d9a4; border-radius: 6px; padding: 8px 10px; margin-top: 8px; color: #7a4d00; }
    .ok { color: #1c6b46; font-weight: bold; }
    .no { color: #b42318; font-weight: bold; }
    .photo { width: 120px; height: 90px; border: 1px solid #d9dee7; border-radius: 4px; }
    .foot { margin-top: 20px; border-top: 1px solid #d9dee7; padding-top: 8px; font-size: 9.5px; color: #667085; }
</style>
</head>
<body>
@php
    $money = fn ($x) => 'Rs. ' . number_format((float) $x);
    $t = $c->tenant;
    $net = (float) $c->net_amount;
    $photos = collect($c->photos ?? [])->take(8)->map(function ($p) {
        $file = storage_path('app/public/' . $p['path']);
        if (!is_file($file) || filesize($file) > 4 * 1024 * 1024) { return null; }
        $mime = mime_content_type($file) ?: 'image/jpeg';
        return ['src' => 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file)), 'caption' => $p['caption'] ?? null];
    })->filter()->values();
@endphp

<div class="head">
    <span class="tag">Checkout receipt</span>
    <div class="brand">Pizi</div>
    <h1>{{ $t->name ?? 'Tenant' }}</h1>
    <div class="muted">{{ $c->property?->name }}@if($c->bedLabel()) · {{ $c->bedLabel() }}@endif · Left on {{ $c->checkout_date->format('d M Y') }}</div>
</div>

<h2>Stay</h2>
<table>
    <tr><td class="k">Phone</td><td class="v">{{ $t->phone ?? '-' }}</td></tr>
    <tr><td class="k">Moved in</td><td class="v">{{ $t?->move_in_date?->format('d M Y') ?? '-' }}</td></tr>
    <tr><td class="k">Left on</td><td class="v">{{ $c->checkout_date->format('d M Y') }}</td></tr>
    <tr><td class="k">Notice given</td><td class="v">{{ $c->notice_given_on?->format('d M Y') ?? 'No notice' }}{{ $c->short_notice ? ' (short notice)' : '' }}</td></tr>
    @if($c->reason)<tr><td class="k">Reason</td><td class="v">{{ $c->reason }}</td></tr>@endif
</table>

<h2>Final account</h2>
<table>
    <tr><td>Security deposit held</td><td class="amt">{{ $money($c->deposit_held) }}</td></tr>
    @foreach($c->charges ?? [] as $ch)
        <tr><td>Less: {{ $ch['label'] }}</td><td class="amt">- {{ $money($ch['amount']) }}</td></tr>
    @endforeach
    <tr class="total"><td>Total cut</td><td class="amt">{{ $money($c->total_charges) }}</td></tr>
</table>
<div class="net {{ $net > 0 ? 'in' : ($net < 0 ? 'out' : 'zero') }}">
    {{ $net > 0 ? 'Owner returns to tenant: ' . $money($net) : ($net < 0 ? 'Tenant pays the owner: ' . $money(-$net) : 'Nothing to pay either way') }}
</div>

<h2>{{ $net > 0 ? 'Deposit returned' : 'Paid by tenant' }}</h2>
<table>
    @forelse($c->payments ?? [] as $p)
        <tr><td>{{ \Carbon\Carbon::parse($p['paid_on'])->format('d M Y') }} · {{ $methods[$p['method']] ?? $p['method'] }}@if(!empty($p['reference'])) · {{ $p['reference'] }}@endif</td><td class="amt">{{ $money($p['amount']) }}</td></tr>
    @empty
        <tr><td class="muted">Nothing yet.</td><td></td></tr>
    @endforelse
</table>
@if($c->settlement === 'refund_pending')
    <div class="pending">Still to return: <b>{{ $money($c->balance) }}</b>@if($c->refund_due_on) by <b>{{ $c->refund_due_on->format('d M Y') }}</b> ({{ $c->refund_days }} days after leaving)@endif.</div>
@elseif($c->settlement === 'due_from_tenant')
    <div class="pending">Tenant still owes: <b>{{ $money($c->balance) }}</b>.</div>
@else
    <div class="muted" style="margin-top:6px">Fully settled.</div>
@endif

<h2>Room check</h2>
<table>
    @forelse($c->checklist ?? [] as $i)
        <tr><td>{{ $i['label'] }}@if($i['note'])<br><span class="muted">{{ $i['note'] }}</span>@endif</td><td class="amt"><span class="{{ $i['ok'] ? 'ok' : 'no' }}">{{ $i['ok'] ? 'OK' : 'Not OK' }}</span></td></tr>
    @empty
        <tr><td class="muted">No checklist saved.</td><td></td></tr>
    @endforelse
    @if($c->meter_reading !== null)<tr><td>Electricity meter reading</td><td class="amt">{{ rtrim(rtrim((string) $c->meter_reading, '0'), '.') }}</td></tr>@endif
</table>
@if($photos->isNotEmpty())
    <table style="margin-top:6px"><tr>
        @foreach($photos as $i => $p)
            @if($i > 0 && $i % 4 === 0)</tr><tr>@endif
            <td style="border:0; width:25%"><img class="photo" src="{{ $p['src'] }}"><br><span class="muted">{{ $p['caption'] }}</span></td>
        @endforeach
    </tr></table>
@endif

<h2>Tenant agreed</h2>
<p>
    @if($c->confirmed_by === 'otp')
        <span class="ok">Confirmed by the tenant with an OTP sent to {{ $t->phone ?? 'their phone' }}</span>
    @else
        <span class="no">Not confirmed by the tenant.</span>@if($c->confirm_note) Reason: {{ $c->confirm_note }}@endif
    @endif
    <br><span class="muted">{{ $c->confirmed_at?->format('d M Y, h:i A') }}@if($c->creator) · checkout done by {{ $c->creator->name }}@endif</span>
</p>
@if($c->notes)<h2>Notes</h2><p>{{ $c->notes }}</p>@endif

<div class="foot">Made with Pizi on {{ now()->format('d M Y, h:i A') }}. Checkout no. {{ $c->id }}.</div>
</body>
</html>
