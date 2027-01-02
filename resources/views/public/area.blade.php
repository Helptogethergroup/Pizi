{{-- Local SEO page: PG / Boys PG / Girls PG in an area or a city. The data comes from App\Services\AreaPages. --}}
@extends('layouts.app')

@php
    $city = $v['city'];
    $s = $v['stats'];
    $isCity = $v['kind'] === 'city';
    $shown = $isCity ? $v['in']->take(48) : $v['in'];
    $inr = fn ($n) => '₹' . number_format((float) $n);
    $genderLabel = ['male' => 'Boys', 'female' => 'Girls', 'unisex' => 'Co-living'];
@endphp

@section('title', $v['title'])
@section('meta_description', $v['description'])
@section('meta_keywords', strtolower($v['word'] . ' in ' . $v['place'] . ', ' . $v['word'] . ' ' . $v['place'] . ', paying guest ' . $v['place'] . ', ' . ($v['gender'] ? '' : 'boys pg ' . $v['place'] . ', girls pg ' . $v['place'] . ', ') . 'pg with food ' . $v['place']))

@unless($v['indexable'])
    {{-- no PG here yet: the page still helps a visitor, but stays out of Google until one is listed --}}
    @push('head')<meta name="robots" content="noindex, follow">@endpush
@endunless

@section('schema')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => array_values(array_filter([
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($v['breadcrumbs'])->values()->map(fn ($c, $i) => array_filter([
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?? url()->current(),
            ]))->all(),
        ],
        $shown->isNotEmpty() || $v['near']->isNotEmpty() ? [
            '@type' => 'ItemList',
            'name' => $v['word'] . ' in ' . $v['place'],
            'itemListElement' => $shown->concat($v['near'])->take(20)->values()->map(fn ($p, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'url' => route('property.show', $p->slug), 'name' => $p->name,
            ])->all(),
        ] : null,
        [
            '@type' => 'FAQPage',
            'mainEntity' => collect($v['faqs'])->map(fn ($f) => [
                '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ])->all(),
        ],
    ])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endsection

@section('content')

{{-- ============ HERO ============ --}}
<section class="bg-cream grain border-b border-ink-900/10">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 pt-10 pb-12 lg:pt-14 lg:pb-16">
        <nav class="text-sm text-ink-900/60 mb-5 flex flex-wrap gap-x-1.5" aria-label="Breadcrumb">
            @foreach($v['breadcrumbs'] as $i => [$label, $url])
                @if($i) <span aria-hidden="true">›</span> @endif
                @if($url)
                    <a href="{{ $url }}" class="hover:text-coral-600">{{ $label }}</a>
                @else
                    <span class="text-ink-900">{{ $label }}</span>
                @endif
            @endforeach
        </nav>

        <span class="text-xs font-semibold text-coral-600 tracking-wider uppercase">
            @if($s['count'])
                {{ $s['count'] }} {{ \App\Services\AreaPages::plural('PG', $s['count']) }}{{ $isCity ? '' : ' in ' . $v['place'] }}
            @elseif($s['near'])
                {{ $s['near'] }} {{ \App\Services\AreaPages::plural('PG', $s['near']) }} within {{ (int) \App\Services\AreaPages::NEAR_KM }} km
            @else
                Coming soon
            @endif
        </span>
        <h1 class="font-display font-black text-4xl md:text-6xl mt-3 leading-tight text-balance">
            {{ $v['h1_lead'] }} <em class="text-coral-500 not-italic">{{ $v['place'] }}</em>
        </h1>
        <p class="mt-2 text-ink-900/60 font-medium">
            {{ $isCity ? ($city->state ?: 'India') : $city->name }}@if($v['pincode']) · PIN {{ $v['pincode'] }}@endif
        </p>

        <p class="mt-5 max-w-3xl text-lg text-ink-900/75 leading-relaxed">{{ $v['intro'] ?: $v['auto_intro'] }}</p>

        @if($v['links'])
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach($v['links'] as $l)
                    <a href="{{ $l['url'] }}" @if($l['active']) aria-current="page" @endif
                       class="px-4 py-2 rounded-full text-sm font-bold transition {{ $l['active'] ? 'bg-ink-950 text-cream' : 'bg-white border border-ink-900/10 text-ink-900 hover:border-coral-500 hover:text-coral-600' }}">
                        {{ $l['label'] }}{{ $isCity ? '' : ' in ' . $v['place'] }}
                    </a>
                @endforeach
            </div>
        @endif

        @if($s['basis'])
            <dl class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-3 max-w-4xl">
                <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
                    <dt class="text-xs text-ink-900/60 font-semibold uppercase tracking-wider">{{ $s['basis_is_near'] ? 'PGs nearby' : 'PGs listed' }}</dt>
                    <dd class="font-display font-black text-2xl mt-1 tabular-nums">{{ $s['basis_is_near'] ? $s['near'] : $s['count'] }}</dd>
                </div>
                <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
                    <dt class="text-xs text-ink-900/60 font-semibold uppercase tracking-wider">Rent from</dt>
                    <dd class="font-display font-black text-2xl mt-1 tabular-nums">{{ $s['from'] ? $inr($s['from']) : '—' }}<span class="text-sm font-sans font-semibold text-ink-900/50">{{ $s['from'] ? '/mo' : '' }}</span></dd>
                </div>
                <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
                    <dt class="text-xs text-ink-900/60 font-semibold uppercase tracking-wider">With food</dt>
                    <dd class="font-display font-black text-2xl mt-1 tabular-nums">{{ $s['food'] }}</dd>
                </div>
                <div class="bg-white rounded-2xl border border-ink-900/10 p-4">
                    @if($v['gender'])
                        <dt class="text-xs text-ink-900/60 font-semibold uppercase tracking-wider">{{ $v['gender'] === 'male' ? 'Boys' : 'Girls' }} only · Co-living</dt>
                        <dd class="font-display font-black text-2xl mt-1 tabular-nums">{{ $v['gender'] === 'male' ? $s['boys'] : $s['girls'] }} · {{ $s['coed'] }}</dd>
                    @else
                        <dt class="text-xs text-ink-900/60 font-semibold uppercase tracking-wider">Boys · Girls · Co-living</dt>
                        <dd class="font-display font-black text-2xl mt-1 tabular-nums">{{ $s['boys'] }} · {{ $s['girls'] }} · {{ $s['coed'] }}</dd>
                    @endif
                </div>
            </dl>
        @endif
    </div>
</section>

{{-- ============ PGs IN THE AREA ============ --}}
@if($shown->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-12">
    <h2 class="font-display font-bold text-2xl md:text-3xl mb-6">{{ $v['word'] }}s in {{ $v['place'] }}</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($shown as $property)
            <div class="relative">
                <x-property-card :property="$property" />
                @if($v['gender'] && $property->gender === 'unisex')
                    <span class="absolute top-3 right-3 z-10 px-2.5 py-1 rounded-full bg-white/95 text-ink-900 text-xs font-bold shadow">Co-living</span>
                @endif
            </div>
        @endforeach
    </div>
    @if($isCity && $v['in']->count() > $shown->count())
        <div class="mt-8 text-center">
            <a href="{{ route('search', array_filter(['city' => $city->slug, 'gender' => $v['gender']])) }}" class="inline-block px-6 py-3 bg-ink-950 hover:bg-coral-500 text-cream rounded-xl font-bold transition">
                See all {{ $v['in']->count() }} {{ strtolower($v['word']) === 'pg' ? 'PGs' : $v['word'] . 's' }} in {{ $city->name }} →
            </a>
        </div>
    @endif
</section>
@endif

{{-- ============ PGs NEAR THE AREA ============ --}}
@if($v['near']->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-12">
    <h2 class="font-display font-bold text-2xl md:text-3xl">{{ $v['word'] }}s near {{ $v['place'] }}</h2>
    <p class="text-ink-900/60 mt-1 mb-6">Within {{ (int) \App\Services\AreaPages::NEAR_KM }} km, nearest first. Distances are approximate.</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($v['near'] as $property)
            <div class="relative">
                <x-property-card :property="$property" />
                @if($property->distance_km !== null)
                    <span class="absolute top-3 right-3 z-10 px-2.5 py-1 rounded-full bg-ink-950/85 text-cream text-xs font-bold tabular-nums">{{ $property->distance_km }} km away</span>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endif

@if($shown->isEmpty() && $v['near']->isEmpty())
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-12">
    <div class="bg-white rounded-2xl border border-ink-900/10 p-10 text-center">
        <p class="text-ink-900/70">No {{ $v['word_lower'] }} is listed in {{ $v['place'] }} yet. Leave your number below and we'll find one for you.</p>
    </div>
</section>
@endif

{{-- ============ RENT, AMENITIES, PLACES ============ --}}
@if($v['sharing'] || $v['amenities'] || $v['landmarks']->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-16">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if($v['sharing'])
            <div class="bg-white rounded-2xl border border-ink-900/10 p-6">
                <h2 class="font-display font-bold text-xl">Rent in {{ $v['place'] }}</h2>
                <p class="text-sm text-ink-900/60 mt-1">Lowest monthly rent listed{{ $s['basis_is_near'] ? ' nearby' : '' }}, by room type.</p>
                <table class="w-full mt-4 text-sm">
                    <tbody class="divide-y divide-ink-900/10">
                        @foreach(['single' => 'Single room', 'double' => 'Double sharing', 'triple' => 'Triple sharing'] as $k => $label)
                            @isset($v['sharing'][$k])
                                <tr>
                                    <th scope="row" class="py-2.5 text-left font-medium text-ink-900/75">{{ $label }}</th>
                                    <td class="py-2.5 text-right font-bold tabular-nums">from {{ $inr($v['sharing'][$k]) }}</td>
                                </tr>
                            @endisset
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($v['amenities'])
            <div class="bg-white rounded-2xl border border-ink-900/10 p-6">
                <h2 class="font-display font-bold text-xl">What PGs here offer</h2>
                <p class="text-sm text-ink-900/60 mt-1">The most common amenities in these PGs.</p>
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach($v['amenities'] as $amenity)
                        <li class="px-3 py-1.5 rounded-full bg-cream border border-ink-900/10 text-sm font-medium">{{ $amenity }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($v['landmarks']->isNotEmpty())
            <div class="bg-white rounded-2xl border border-ink-900/10 p-6">
                <h2 class="font-display font-bold text-xl">{{ $isCity ? 'Popular places in ' . $city->name : 'Places near ' . $v['place'] }}</h2>
                <p class="text-sm text-ink-900/60 mt-1">Colleges, offices and metro stations, with PGs near each.</p>
                <ul class="mt-4 divide-y divide-ink-900/10 text-sm">
                    @foreach($v['landmarks'] as $lm)
                        <li>
                            <a href="{{ route('landmark.show', $lm->slug) }}" class="flex justify-between gap-3 py-2.5 hover:text-coral-600">
                                <span class="font-medium">PG near {{ $lm->name }}</span>
                                @if(isset($lm->distance_km))<span class="text-ink-900/50 tabular-nums whitespace-nowrap">{{ $lm->distance_km }} km</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
@endif

{{-- ============ WHY PIZI ============ --}}
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-16">
    <h2 class="font-display font-bold text-2xl md:text-3xl">Why book your PG in {{ $v['place'] }} on Pizi</h2>
    <ul class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['Zero brokerage', 'You pay the PG\'s rent and deposit only. Pizi charges tenants nothing.'],
            ['Real listings', 'Rent, photos, rules and amenities on every PG. Verified PGs carry a badge.'],
            ['Free site visit', 'See the room before you pay. Our team fixes the visit for you.'],
            ['Help on call', 'Tell us your budget and we call back, usually within 30 minutes.'],
        ] as [$head, $body])
            <li class="bg-white rounded-2xl border border-ink-900/10 p-5">
                <h3 class="font-display font-bold text-lg text-ink-950">{{ $head }}</h3>
                <p class="text-sm text-ink-900/70 mt-1.5 leading-relaxed">{{ $body }}</p>
            </li>
        @endforeach
    </ul>
</section>

{{-- ============ FAQ + CALLBACK ============ --}}
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-16">
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8 items-start">
        <div class="lg:col-span-3">
            <h2 class="font-display font-bold text-2xl md:text-3xl">{{ $v['word'] }} in {{ $v['place'] }}: questions people ask</h2>
            <div class="mt-6 divide-y divide-ink-900/10 border-y border-ink-900/10">
                @foreach($v['faqs'] as $i => [$q, $a])
                    <details class="group py-4" @if($i === 0) open @endif>
                        <summary class="flex justify-between gap-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-bold text-ink-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-500 rounded">
                            <span>{{ $q }}</span>
                            <span class="text-coral-500 transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-2 text-ink-900/75 leading-relaxed">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('leads.store') }}" class="lg:col-span-2 bg-ink-950 text-cream rounded-2xl p-6 space-y-3 lg:sticky lg:top-24">
            @csrf
            <input type="hidden" name="preferred_city" value="{{ $city->name }}">
            @unless($isCity)<input type="hidden" name="preferred_locality" value="{{ $v['place'] }}">@endunless
            <input type="hidden" name="source" value="website">
            <h2 class="font-display font-bold text-xl">Didn't find the right PG{{ $isCity ? '' : ' in ' . $v['place'] }}?</h2>
            <p class="text-sm text-cream/70">Tell us what you need. Our team calls you back, usually within 30 minutes.</p>
            <label class="sr-only" for="area-lead-name">Your name</label>
            <input id="area-lead-name" name="name" required maxlength="120" placeholder="Your name *" value="{{ auth()->user()->name ?? '' }}"
                   class="w-full px-4 py-3 rounded-xl bg-white text-ink-950 border border-transparent focus:border-coral-500 outline-none text-sm">
            <label class="sr-only" for="area-lead-phone">Phone number</label>
            <input id="area-lead-phone" name="phone" required type="tel" inputmode="numeric" maxlength="15" placeholder="Phone number *" value="{{ auth()->user()->phone ?? '' }}"
                   class="w-full px-4 py-3 rounded-xl bg-white text-ink-950 border border-transparent focus:border-coral-500 outline-none text-sm">
            @error('phone')<p class="text-sm text-coral-400">{{ $message }}</p>@enderror
            <div class="grid grid-cols-2 gap-3">
                <label class="sr-only" for="area-lead-gender">PG for</label>
                <select id="area-lead-gender" name="preferred_gender" class="w-full px-3 py-3 rounded-xl bg-white text-ink-950 outline-none text-sm">
                    <option value="">PG for…</option>
                    <option value="male" @selected($v['gender'] === 'male')>Boys</option>
                    <option value="female" @selected($v['gender'] === 'female')>Girls</option>
                    <option value="unisex">Co-living</option>
                </select>
                <label class="sr-only" for="area-lead-budget">Budget</label>
                <select id="area-lead-budget" name="budget_max" class="w-full px-3 py-3 rounded-xl bg-white text-ink-950 outline-none text-sm">
                    <option value="">Budget…</option>
                    @foreach([6000, 8000, 10000, 12000, 15000, 20000, 25000] as $b)
                        <option value="{{ $b }}">Up to {{ $inr($b) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-3.5 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold transition">Call me back →</button>
        </form>
    </div>
</section>

{{-- ============ OTHER AREAS ============ --}}
@if($v['nearby_areas']->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 lg:px-8 pt-16">
    <h2 class="font-display font-bold text-2xl md:text-3xl">
        {{ $isCity ? $v['word'] . ' by area in ' . $city->name : $v['word'] . 's in areas near ' . $v['place'] }}
    </h2>
    <ul class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($v['nearby_areas'] as $na)
            <li>
                <a href="{{ $na['url'] }}" class="flex items-center justify-between gap-3 h-full bg-white rounded-xl border border-ink-900/10 px-4 py-3 hover:border-coral-500 transition">
                    <span>
                        <span class="block font-bold text-ink-950">{{ $v['word'] }} in {{ $na['name'] }}</span>
                        <span class="block text-xs text-ink-900/55 mt-0.5 tabular-nums">
                            {{ collect([$na['pincode'] ? 'PIN ' . $na['pincode'] : null, $na['count'] ? $na['count'] . ' ' . \App\Services\AreaPages::plural('PG', $na['count']) : null, $na['km'] !== null ? $na['km'] . ' km' : null])->filter()->implode(' · ') }}
                        </span>
                    </span>
                    <span class="text-coral-500" aria-hidden="true">→</span>
                </a>
            </li>
        @endforeach
    </ul>
    <p class="mt-6"><a href="{{ route('areas.index') }}" class="font-bold text-coral-600 hover:underline">See all PG locations →</a></p>
</section>
@endif

@endsection
