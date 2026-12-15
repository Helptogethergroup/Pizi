<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt - {{ $payment->receipt_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #f3f4f6; color: #111827; }
        .amount-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @page { size: A4; margin: 12mm; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none !important; border: 1px solid #e5e7eb !important; border-radius: 8px !important; max-width: none !important; padding: 18px !important; margin: 0 !important; }
            .sheet * { break-inside: avoid; }
        }
    </style>
@include('partials.emoji-icons')
{{-- Tailwind, built into our own file (scripts/build-css.sh). Keep it last in the head. --}}
<link rel="stylesheet" href="{{ asset('css/pizi-plain.css') }}?v={{ @filemtime(public_path('css/pizi-plain.css')) }}">
</head>
@php
    $bill = $payment->bill;
    $tenant = $payment->tenant;
    $due = (float) $bill->due_amount;
    $back = request()->routeIs('admin.*') ? route('admin.rent.show', $bill) : route('owner.rent.show', $bill);
    $pdfUrl = request()->routeIs('admin.*') ? null : route('owner.rent.receipt.pdf', $payment);
@endphp
<body class="py-6 px-3">

    {{-- Buttons on top, so they are always visible --}}
    <div class="no-print max-w-2xl mx-auto mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ $back }}" class="px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-sm font-bold text-gray-700 hover:bg-gray-50">&larr; Back to bill</a>
        <div class="ml-auto flex gap-2">
            @if($pdfUrl)
                <a href="{{ $pdfUrl }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold"><i class="fa-solid fa-file-arrow-down fa-fw"></i> Download PDF</a>
            @endif
            <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-gray-900 hover:bg-black text-white text-sm font-bold"><i class="fa-solid fa-print fa-fw"></i> Print</button>
        </div>
    </div>

    <div class="sheet max-w-2xl mx-auto bg-white p-8 rounded-2xl shadow-lg">

        <div class="flex justify-between items-start pb-5 border-b-2 border-gray-900">
            <div>
                <img src="{{ asset('assets/images/logo.png') }}" alt="Pizi" class="h-12 w-auto">
                <p class="text-xs text-gray-500 mt-1">Live Better. Stay Smarter.</p>
            </div>
            <div class="text-right">
                <div class="text-[11px] text-gray-500 uppercase font-bold tracking-wide">Rent receipt</div>
                <div class="font-mono font-bold text-base">{{ $payment->receipt_number }}</div>
                <div class="text-xs text-gray-500">{{ $payment->paid_at->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 mt-6">
            <div>
                <div class="text-[11px] text-gray-500 uppercase font-bold tracking-wide mb-1">Received from</div>
                <div class="font-bold text-lg">{{ $tenant->name }}</div>
                <div class="text-sm text-gray-600">{{ $tenant->phone }}</div>
                @if($tenant->email)<div class="text-sm text-gray-600">{{ $tenant->email }}</div>@endif
                <div class="text-sm text-gray-600 mt-1">{{ $bill->property?->name }}@if($tenant->room_number) &middot; Room {{ $tenant->room_number }}@if($tenant->bed_number), Bed {{ $tenant->bed_number }}@endif @endif</div>
            </div>
            <div>
                <div class="text-[11px] text-gray-500 uppercase font-bold tracking-wide mb-1">Rent for</div>
                <div class="font-bold text-lg">{{ $bill->month_label }}</div>
                <div class="text-sm font-mono text-gray-600">Bill {{ $bill->bill_number }}</div>
                <div class="text-sm text-gray-600 mt-1">Due date {{ $bill->due_date->format('d M Y') }}</div>
            </div>
        </div>

        <div class="amount-box mt-6 rounded-2xl p-5 flex items-center justify-between" style="background: #ecfdf5; border: 1px solid #a7f3d0;">
            <div>
                <div class="text-[11px] uppercase font-bold tracking-wide text-emerald-800">Amount paid</div>
                <div class="font-extrabold text-4xl text-emerald-900 mt-1">₹{{ number_format($payment->amount, 2) }}</div>
                <div class="text-sm text-emerald-800/80 mt-1">by {{ $payment->method_label }}@if($payment->transaction_ref) &middot; Ref {{ $payment->transaction_ref }}@endif</div>
            </div>
            <div class="text-right">
                @if($due > 0)
                    <div class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Part payment</div>
                    <div class="text-sm text-gray-700 mt-2">Still due <b class="text-rose-600">₹{{ number_format($due, 0) }}</b></div>
                @else
                    <div class="inline-block px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold">&#10003; Fully paid</div>
                @endif
            </div>
        </div>

        <table class="w-full mt-5 text-sm">
            <tr class="border-b border-gray-100"><td class="py-2 text-gray-500">Bill amount</td><td class="py-2 text-right font-semibold">₹{{ number_format($bill->total_amount, 0) }}</td></tr>
            <tr class="border-b border-gray-100"><td class="py-2 text-gray-500">Paid so far (all payments)</td><td class="py-2 text-right font-semibold text-emerald-700">₹{{ number_format($bill->paid_amount, 0) }}</td></tr>
            <tr class="border-b border-gray-100"><td class="py-2 text-gray-500">Balance due</td><td class="py-2 text-right font-semibold {{ $due > 0 ? 'text-rose-600' : 'text-gray-400' }}">₹{{ number_format($due, 0) }}</td></tr>
            <tr><td class="py-2 text-gray-500">Received by</td><td class="py-2 text-right font-semibold">{{ $payment->receivedBy?->name ?? 'Owner' }}</td></tr>
        </table>

        @php $pendingItems = $tenant->pendingItems(); @endphp
        @if($pendingItems)
            <div class="mt-5 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                <div class="text-[11px] text-amber-800 uppercase font-bold tracking-wide mb-2">Still pending from the tenant</div>
                @foreach($pendingItems as $item)
                    <div class="flex justify-between"><span>{{ $item['label'] }}</span><span class="font-bold">₹{{ number_format($item['amount'], 0) }}</span></div>
                @endforeach
            </div>
        @endif

        @if($payment->notes)
            <div class="mt-5 p-3 bg-gray-50 rounded-xl text-sm text-gray-700"><b>Note:</b> {{ $payment->notes }}</div>
        @endif

        <div class="mt-8 pt-5 border-t border-gray-200 text-center text-xs text-gray-500">
            <p>This is a computer-generated receipt. No signature required.</p>
            <p class="mt-1">Questions? contact@pizi.in</p>
            <p class="mt-2 font-bold text-gray-700">Thank you for your payment!</p>
        </div>
    </div>
</body>
</html>
