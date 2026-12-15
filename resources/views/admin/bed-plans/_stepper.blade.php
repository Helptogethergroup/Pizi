{{-- Progress of making a deal. $stage: 0 = nothing picked, 1 = owner picked (20%), 2 = deal made (60%), 3 = first month paid, done (100%) --}}
@php
    $stage = $stage ?? 0;
    $pct = [0 => 0, 1 => 20, 2 => 60, 3 => 100][$stage];
    $steps = [
        [1, 'fa-user-check', 'Pick an owner', $stage >= 1 ? ($ownerName ?? 'Owner picked') : 'Choose the owner from the list.', '#7c3aed', '#f4f1ff'],
        [2, 'fa-handshake', 'Make the deal', $stage >= 2 ? 'Deal is set and started.' : 'Choose bed or room, set the price and GST, and start it.', '#0ea5e9', '#effaff'],
        [3, 'fa-wallet', 'Owner pays from the wallet', $stage >= 3 ? 'Paid. The owner has been told on WhatsApp.' : ($stage === 2 ? 'Bed Wallet is short. The owner must recharge.' : 'The month is charged from their Bed Wallet.'), '#10b981', '#effcf6'],
    ];
@endphp
<div class="bp-card rounded-2xl p-5 bg-white mt-6">
    <div class="flex items-center justify-between mb-3">
        <div class="text-xs font-bold uppercase tracking-wide text-ink-900/50">Progress</div>
        <div class="text-sm font-black {{ $stage === 3 ? 'text-emerald-600' : 'text-ink-900/70' }}">{{ $pct }}%</div>
    </div>
    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
        <div class="h-full rounded-full transition-all duration-700 ease-out" style="width: {{ $pct }}%; background: linear-gradient(90deg, #8b5cf6, #0ea5e9, #10b981)"></div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
        @foreach($steps as [$n, $ic, $title, $text, $c, $bg])
            @php $done = $stage >= $n; $current = $stage === $n - 1; @endphp
            <div class="rounded-2xl p-4 flex gap-3 border {{ $current ? 'border-2' : 'border-ink-900/5' }}" style="background: linear-gradient(135deg, {{ $bg }}, #fff); {{ $current ? 'border-color: ' . $c : '' }}">
                <span class="shrink-0 w-10 h-10 rounded-full inline-flex items-center justify-center {{ $done ? 'text-white' : '' }}" style="{{ $done ? 'background: ' . $c : 'background: #fff; color: ' . $c . '; border: 2px solid ' . $c }}">
                    <i class="fa-solid {{ $done ? 'fa-check' : $ic }}"></i>
                </span>
                <div>
                    <div class="font-bold">{{ $title }} @if($done)<span class="text-[10px] font-bold uppercase ml-1 px-1.5 py-0.5 rounded-full text-white" style="background: {{ $c }}">Done</span>@endif</div>
                    <div class="text-xs text-ink-900/60 mt-0.5">{{ $text }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
