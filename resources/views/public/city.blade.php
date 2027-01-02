@extends('layouts.app')

@section('title', ($city->meta_title ?: 'PG in ' . $city->name . ' – Verified Boys & Girls PGs | Pizi'))
@section('meta_description', $city->meta_description ?: 'Find verified PGs in ' . $city->name . ' for boys, girls and working professionals. Compare rents, amenities and locations with zero brokerage and free site visits on Pizi.')

@if($properties->total() === 0)
    {{-- a city with no live PG is not linked or listed anywhere, and is kept out of Google --}}
    @push('head')<meta name="robots" content="noindex, follow">@endpush
@endif

@section('content')
<section class="bg-cream grain border-b border-ink-900/10">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 py-16">
        <span class="text-xs font-semibold text-coral-600 tracking-wider uppercase">{{ $properties->total() }} PGs available</span>
        <h1 class="font-display font-black text-5xl md:text-6xl mt-3">PGs in <em class="text-coral-500 not-italic">{{ $city->name }}</em></h1>
        @if($city->description)
            <p class="mt-4 max-w-3xl text-lg text-ink-900/70 leading-relaxed">{{ $city->description }}</p>
        @endif
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 lg:px-8 py-12">
    @if($genderPages->isNotEmpty())
        <div class="mb-8 flex flex-wrap gap-2">
            @foreach($genderPages as $gp)
                <a href="{{ $gp['url'] }}" class="px-4 py-2 bg-ink-950 text-cream rounded-full text-sm font-bold hover:bg-coral-500 transition">{{ $gp['label'] }} →</a>
            @endforeach
        </div>
    @endif

    @if($areas->count())
        <div class="mb-12">
            <h2 class="font-display font-bold text-2xl mb-4">Popular areas in {{ $city->name }}</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($areas as $row)
                    <a href="{{ $row['url'] }}"
                       class="px-4 py-2 bg-white border border-ink-900/10 rounded-full text-sm font-medium hover:border-coral-500 hover:text-coral-600">
                        PG in {{ $row['area']->name }}@if($row['count']) <span class="text-ink-900/40">({{ $row['count'] }})</span>@endif
                    </a>
                @endforeach
                <a href="{{ route('areas.index') }}" class="px-4 py-2 rounded-full text-sm font-bold text-coral-600 hover:underline">All locations →</a>
            </div>
        </div>
    @endif

    @if($properties->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($properties as $property)
                <x-property-card :property="$property" />
            @endforeach
        </div>
        <div class="mt-10">{{ $properties->links() }}</div>
    @else
        <p class="text-center text-ink-900/60 py-20">No PGs listed in {{ $city->name }} yet. Check back soon!</p>
    @endif
</section>
@endsection
