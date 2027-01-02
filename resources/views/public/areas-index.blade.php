{{-- Every local area page, by city (App\Services\AreaPages::allIndexable). --}}
@extends('layouts.app')

@section('title', 'PG Locations in Delhi NCR: Areas, PIN Codes and PGs | Pizi')
@section('meta_description', 'Find a PG by area in Delhi, Noida, Gurgaon, Ghaziabad and Faridabad. See every area with its PIN code and number of PGs, with boys and girls PGs in each.')

@section('content')
<section class="bg-cream grain border-b border-ink-900/10">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 pt-10 pb-12 lg:pt-14">
        <nav class="text-sm text-ink-900/60 mb-5" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-coral-600">Home</a> › <span class="text-ink-900">PG locations</span>
        </nav>
        <h1 class="font-display font-black text-4xl md:text-6xl leading-tight">PG by <em class="text-coral-500 not-italic">area</em></h1>
        <p class="mt-4 max-w-3xl text-lg text-ink-900/75 leading-relaxed">
            Every area where Pizi lists PGs, with its PIN code and the number of PGs in it. Open an area to see its PGs, rents, and boys and girls PGs.
        </p>
        @if($cities->count() > 1)
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach($cities as $c)
                    <a href="#{{ $c->slug }}" class="px-4 py-2 bg-white border border-ink-900/10 rounded-full text-sm font-bold hover:border-coral-500 hover:text-coral-600">{{ $c->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>

@foreach($cities as $c)
    <section id="{{ $c->slug }}" class="max-w-7xl mx-auto px-4 lg:px-8 pt-12 scroll-mt-24">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="font-display font-bold text-2xl md:text-3xl">PG in {{ $c->name }}</h2>
            <a href="{{ route('city.show', $c->slug) }}" class="text-sm font-bold text-coral-600 hover:underline">All PGs in {{ $c->name }} →</a>
        </div>
        <div class="mt-5 overflow-x-auto bg-white rounded-2xl border border-ink-900/10">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wider text-ink-900/55">
                    <tr class="border-b border-ink-900/10">
                        <th scope="col" class="px-4 py-3 font-semibold">Area</th>
                        <th scope="col" class="px-4 py-3 font-semibold">PIN code</th>
                        <th scope="col" class="px-4 py-3 font-semibold text-right">PGs</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Boys / Girls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-900/10">
                    @foreach($groups[$c->id] as $row)
                        @php($a = $row['area'])
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('locality.show', [$c->slug, $a->slug]) }}" class="font-bold text-ink-950 hover:text-coral-600">PG in {{ $a->name }}</a></td>
                            <td class="px-4 py-3 tabular-nums text-ink-900/70">{{ $a->pincode ?: '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-right">{{ $row['count'] ?: ($row['near'] ? $row['near'] . ' nearby' : '—') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($row['boys'])<a href="{{ route('area.boys', [$c->slug, $a->slug]) }}" class="text-coral-600 font-semibold hover:underline">Boys</a>@endif
                                @if($row['boys'] && $row['girls']) <span class="text-ink-900/30">·</span> @endif
                                @if($row['girls'])<a href="{{ route('area.girls', [$c->slug, $a->slug]) }}" class="text-coral-600 font-semibold hover:underline">Girls</a>@endif
                                @unless($row['boys'] || $row['girls'])<span class="text-ink-900/40">—</span>@endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endforeach

@if($cities->isEmpty())
    <section class="max-w-7xl mx-auto px-4 lg:px-8 pt-12">
        <p class="text-ink-900/60">Area pages will show here as soon as PGs are listed.</p>
    </section>
@endif
@endsection
