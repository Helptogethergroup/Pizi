@extends('layouts.dashboard')
@section('title', 'Area pages — SEO')
@section('content')

<div class="flex justify-between items-start mb-6 flex-wrap gap-4">
    <div>
        <h1 class="font-display font-black text-3xl">Area pages</h1>
        <p class="text-ink-900/60 mt-1 max-w-2xl">Each area has a "PG in …" page, and a Boys PG and Girls PG page when it has those PGs. A page goes live on Google once a PG is listed in or near the area.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('areas.index') }}" target="_blank" rel="noopener" class="px-4 py-3 bg-white border border-ink-200 rounded-xl font-bold text-sm">See live list ↗</a>
        <a href="{{ route('seo.areas.create') }}" class="px-5 py-3 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold transition">+ Add area</a>
    </div>
</div>

@if(session('success'))
    <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-semibold">{{ session('success') }}</div>
@endif

<div class="flex flex-wrap gap-2 mb-4">
    <a href="{{ route('seo.areas.index') }}" class="px-3 py-1.5 rounded-full text-sm font-bold {{ $cityId ? 'bg-white border border-ink-200' : 'bg-ink-950 text-white' }}">All cities</a>
    @foreach($cities as $c)
        <a href="{{ route('seo.areas.index', ['city' => $c->id]) }}" class="px-3 py-1.5 rounded-full text-sm font-bold {{ $cityId === $c->id ? 'bg-ink-950 text-white' : 'bg-white border border-ink-200' }}">{{ $c->name }}</a>
    @endforeach
</div>

<div class="bg-white rounded-2xl border border-ink-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-xs uppercase tracking-wider text-ink-900/55 border-b border-ink-100">
            <tr>
                <th class="px-4 py-3 font-semibold">Area</th>
                <th class="px-4 py-3 font-semibold">PIN</th>
                <th class="px-4 py-3 font-semibold text-right">PGs in</th>
                <th class="px-4 py-3 font-semibold text-right">Nearby</th>
                <th class="px-4 py-3 font-semibold">On Google</th>
                <th class="px-4 py-3 font-semibold"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-ink-100">
            @forelse($areas as $a)
                @php($st = $stats[$a->id] ?? ['in' => 0, 'near' => 0, 'live' => false, 'boys' => false, 'girls' => false, 'has_centre' => false])
                <tr class="{{ $a->is_active ? '' : 'opacity-50' }}">
                    <td class="px-4 py-3">
                        <a href="{{ route('locality.show', [$a->city->slug, $a->slug]) }}" target="_blank" rel="noopener" class="font-bold text-ink-950 hover:text-coral-600">{{ $a->name }}</a>
                        <div class="text-xs text-ink-900/50">{{ $a->city->name }}@unless($a->is_active) · switched off @endunless @if($a->is_active && !$st['has_centre']) · no map point yet @endif</div>
                    </td>
                    <td class="px-4 py-3 tabular-nums {{ $a->pincode ? '' : 'text-ink-900/40' }}">{{ $a->pincode ?: 'add' }}</td>
                    <td class="px-4 py-3 tabular-nums text-right font-bold">{{ $st['in'] }}</td>
                    <td class="px-4 py-3 tabular-nums text-right text-ink-900/60">{{ $st['near'] }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($a->is_active && $st['live'])
                            <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold">Live</span>
                            @if($st['boys'])<span class="text-xs bg-sky-100 text-sky-800 px-2 py-0.5 rounded-full font-bold">Boys</span>@endif
                            @if($st['girls'])<span class="text-xs bg-pink-100 text-pink-800 px-2 py-0.5 rounded-full font-bold">Girls</span>@endif
                        @else
                            <span class="text-xs bg-ink-100 text-ink-700 px-2 py-0.5 rounded-full font-bold" title="Goes live when a PG is listed in or near this area">Waiting for PGs</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('seo.areas.edit', $a) }}" class="px-3 py-1.5 bg-coral-500 text-white rounded-lg text-sm font-bold">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-ink-900/60">No areas yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-ink-900/50 mt-3">Counts update every 15 minutes. "PGs in": PGs inside the area. "Nearby": within 5 km.</p>

@endsection
