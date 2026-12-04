@extends('layouts.dashboard')
@section('title', 'Electricity meters — Owner')
@section('content')

<h1 class="font-display font-black text-3xl mb-1">Electricity meters</h1>
<p class="text-ink-900/60 text-sm max-w-3xl">Connect your Frontier prepaid meters to see every room's meter balance and electricity used, in one place. Pizi only reads from Frontier for now. Your Frontier password is saved encrypted and is never shown again.</p>

@if(session('success'))
    <div class="mt-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3 rounded-xl">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mt-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 rounded-xl">{{ session('error') }}</div>
@endif

{{-- Connect --}}
<form method="POST" action="{{ route('owner.electricity.connect') }}" class="mt-6 bg-white rounded-2xl border border-ink-900/10 p-5">
    @csrf
    <h2 class="font-display font-bold text-lg">{{ count($accounts) ? 'Connect another Frontier login' : 'Connect your Frontier login' }}</h2>
    <p class="text-xs text-ink-900/50 mt-1">The username and password Frontier Meters gave you. Frontier must also allow Pizi's server (ask Frontier to whitelist it) or the login will be refused.</p>
    <div class="grid sm:grid-cols-3 gap-3 mt-4">
        <label class="text-sm"><span class="font-bold">Username</span>
            <input name="username" value="{{ old('username') }}" required maxlength="100" autocomplete="off" class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200"></label>
        <label class="text-sm"><span class="font-bold">Password</span>
            <input name="password" type="password" required maxlength="100" autocomplete="new-password" class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200"></label>
        <div class="flex items-end"><button class="px-5 py-2.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold text-sm">Connect</button></div>
    </div>
</form>

@foreach($accounts as $a)
    <div class="mt-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-black text-xl">Frontier login: {{ $a['username'] }}</h2>
                <p class="text-xs mt-1 {{ $a['status'] === 'ok' ? 'text-ink-900/50' : 'text-rose-600 font-semibold' }}">
                    @if($a['status'] === 'ok') Last updated {{ \Illuminate\Support\Carbon::parse($a['last_synced_at'])->diffForHumans() }} (Pizi also updates it every morning)
                    @else {{ $a['last_error'] ?: 'Not read yet.' }} @endif
                </p>
            </div>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('owner.electricity.sync', $a['id']) }}">@csrf
                    <button class="px-4 py-2 rounded-xl bg-ink-950 text-cream text-sm font-bold">Update now</button></form>
                <form method="POST" action="{{ route('owner.electricity.disconnect', $a['id']) }}" onsubmit="return confirm('Remove this Frontier login from Pizi? Your meters stay with Frontier.')">@csrf @method('DELETE')
                    <button class="px-4 py-2 rounded-xl border border-rose-300 text-rose-700 text-sm font-bold">Disconnect</button></form>
            </div>
        </div>

        @foreach($a['properties'] as $p)
            <div class="mt-4 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
                <div class="p-4 border-b border-ink-900/10 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-display font-bold">{{ $p['name'] }}</div>
                        <div class="text-xs text-ink-900/50">Frontier property balance: ₹{{ number_format((float) $p['balance'], 2) }} · {{ count($p['meters']) }} meters</div>
                    </div>
                    <form method="POST" action="{{ route('owner.electricity.properties.map', $p['id']) }}" class="flex items-center gap-2">
                        @csrf @method('PATCH')
                        <label class="text-xs font-bold text-ink-900/60" for="pg{{ $p['id'] }}">This is my PG:</label>
                        <select id="pg{{ $p['id'] }}" name="property_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-ink-200 text-sm min-w-[12rem]">
                            <option value="">Not chosen</option>
                            @foreach($pgs as $pg)<option value="{{ $pg->id }}" @selected($p['pg_id'] === $pg->id)>{{ $pg->name }}</option>@endforeach
                        </select>
                    </form>
                </div>
                <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-ink-900/5 text-left text-ink-900/60 text-xs uppercase">
                        <tr><th class="px-4 py-3">Meter</th><th>Status</th><th class="text-right">Balance</th><th class="text-right">Used (grid / DG kWh)</th><th class="text-right">Rate</th><th class="pl-6">Room</th>@if($actionsEnabled)<th class="pl-6">Recharge / power</th>@endif</tr>
                    </thead>
                    <tbody>
                    @forelse($p['meters'] as $m)
                        <tr class="border-t border-ink-900/5">
                            <td class="px-4 py-3"><div class="font-semibold">{{ $m['name'] ?: '-' }}</div><div class="text-xs text-ink-900/40">No. {{ $m['meter_no'] }}</div></td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $m['is_connected'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $m['is_connected'] ? 'On' : 'Off' }}</span>
                                @if($m['last_seen'])<div class="text-[11px] text-ink-900/40 mt-0.5">seen {{ \Illuminate\Support\Carbon::parse($m['last_seen'])->diffForHumans() }}</div>@endif
                            </td>
                            <td class="text-right font-semibold {{ ($m['balance'] ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-700' }}">₹{{ number_format((float) $m['balance'], 2) }}</td>
                            <td class="text-right">{{ number_format((float) $m['kwh_eb'], 2) }} / {{ number_format((float) $m['kwh_dg'], 2) }}</td>
                            <td class="text-right">₹{{ number_format((float) $m['eb_tariff'], 2) }}/unit</td>
                            <td class="pl-6 py-2">
                                @if($p['pg_id'])
                                    <form method="POST" action="{{ route('owner.electricity.meters.map', $m['id']) }}">
                                        @csrf @method('PATCH')
                                        <select name="room_id" onchange="this.form.submit()" aria-label="Room of meter {{ $m['name'] }}" class="px-2 py-1.5 rounded-lg border border-ink-200 text-sm w-32">
                                            <option value="">No room</option>
                                            @foreach(($rooms[$p['pg_id']] ?? collect()) as $room)<option value="{{ $room->id }}" @selected($m['room_id'] === $room->id)>Room {{ $room->room_number }}</option>@endforeach
                                        </select>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-900/40">Choose the PG first</span>
                                @endif
                            </td>
                            @if($actionsEnabled)
                            <td class="pl-6 py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('owner.electricity.meters.recharge', $m['id']) }}" class="flex gap-1"
                                          onsubmit="return confirm('Put ₹' + this.amount.value + ' on meter {{ $m['name'] }}? Do this only after you have taken the money from the tenant.')">
                                        @csrf
                                        <input name="amount" type="number" min="1" step="1" required inputmode="numeric" placeholder="₹" aria-label="Recharge amount" class="w-20 px-2 py-1.5 rounded-lg border border-ink-200 text-sm">
                                        <button class="px-3 py-1.5 rounded-lg bg-coral-500 text-white text-xs font-bold">Recharge</button>
                                    </form>
                                    <form method="POST" action="{{ route('owner.electricity.meters.supply', $m['id']) }}"
                                          onsubmit="return confirm('{{ $m['is_connected'] ? 'Switch OFF the power of meter ' . $m['name'] . '? The room will have no electricity.' : 'Switch the power of meter ' . $m['name'] . ' back ON?' }}')">
                                        @csrf
                                        <input type="hidden" name="action" value="{{ $m['is_connected'] ? 'off' : 'on' }}">
                                        <button class="px-3 py-1.5 rounded-lg border text-xs font-bold {{ $m['is_connected'] ? 'border-rose-300 text-rose-700' : 'border-emerald-400 text-emerald-700' }}">{{ $m['is_connected'] ? 'Turn off' : 'Turn on' }}</button>
                                    </form>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $actionsEnabled ? 7 : 6 }}" class="px-4 py-8 text-center text-ink-900/50">No meters in this property.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        @endforeach
        @if(!count($a['properties']))
            <p class="mt-4 text-sm text-ink-900/50">Frontier returned no properties for this login.</p>
        @endif

        @if(count($a['recent_actions']))
            <div class="mt-4 bg-white rounded-2xl border border-ink-900/10 overflow-hidden">
                <div class="p-4 border-b border-ink-900/10 font-display font-bold">Recent recharges and power changes</div>
                <table class="w-full text-sm">
                    <tbody>
                    @foreach($a['recent_actions'] as $x)
                        <tr class="border-t border-ink-900/5 first:border-0">
                            <td class="px-4 py-2.5 whitespace-nowrap text-xs text-ink-900/50">{{ \Illuminate\Support\Carbon::parse($x['at'])->format('d M, h:i A') }}</td>
                            <td class="font-semibold">Meter {{ $x['meter'] }}</td>
                            <td>{{ $x['type'] === 'recharge' ? 'Recharge ₹' . number_format((float) $x['amount']) : ($x['type'] === 'supply_on' ? 'Power ON' : 'Power OFF') }}</td>
                            <td><span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $x['status'] === 'success' ? 'bg-emerald-100 text-emerald-800' : ($x['status'] === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900') }}">{{ $x['status'] }}</span></td>
                            <td class="text-xs text-ink-900/50 pr-4">{{ $x['message'] }}@if($x['by']) · {{ $x['by'] }}@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endforeach

@endsection
