@extends('layouts.dashboard')
@section('title', ($area->exists ? 'Edit ' . $area->name : 'Add area') . ' — Area pages')
@section('content')

<div class="mb-6">
    <a href="{{ route('seo.areas.index', $area->exists ? ['city' => $area->city_id] : []) }}" class="text-coral-500 font-bold">← Back to Area pages</a>
    <h1 class="font-display font-black text-3xl mt-2">{{ $area->exists ? $area->name . ', ' . $area->city->name : 'Add an area' }}</h1>
    @if($area->exists)
        <p class="text-ink-900/60 mt-1">Page: <a href="{{ route('locality.show', [$area->city->slug, $area->slug]) }}" target="_blank" rel="noopener" class="text-coral-600 font-semibold break-all">{{ route('locality.show', [$area->city->slug, $area->slug]) }}</a></p>
    @endif
</div>

@if($errors->any())
    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm max-w-3xl">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

<form method="POST" action="{{ $area->exists ? route('seo.areas.update', $area) : route('seo.areas.store') }}" class="bg-white p-6 rounded-2xl border border-ink-100 max-w-3xl space-y-5">
    @csrf
    @if($area->exists) @method('PATCH') @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="f-name" class="text-xs font-bold uppercase text-ink-900/60">Area name *</label>
            <input id="f-name" name="name" required maxlength="120" value="{{ old('name', $area->name) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            @if($area->exists)<p class="text-xs text-ink-500 mt-1">Changing the name keeps the same web address.</p>@endif
        </div>
        <div>
            <label for="f-city" class="text-xs font-bold uppercase text-ink-900/60">City *</label>
            @if($area->exists)
                <input id="f-city" disabled value="{{ $area->city->name }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 bg-ink-100/40">
            @else
                <select id="f-city" name="city_id" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
                    <option value="">Choose…</option>
                    @foreach($cities as $c)
                        <option value="{{ $c->id }}" @selected(old('city_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div>
            <label for="f-pin" class="text-xs font-bold uppercase text-ink-900/60">PIN code</label>
            <input id="f-pin" name="pincode" inputmode="numeric" maxlength="6" value="{{ old('pincode', $area->pincode) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 tabular-nums">
        </div>
        <div>
            <label for="f-lat" class="text-xs font-bold uppercase text-ink-900/60">Latitude</label>
            <input id="f-lat" name="latitude" inputmode="decimal" value="{{ old('latitude', $area->latitude) }}" placeholder="28.6300" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 tabular-nums">
        </div>
        <div>
            <label for="f-lng" class="text-xs font-bold uppercase text-ink-900/60">Longitude</label>
            <input id="f-lng" name="longitude" inputmode="decimal" value="{{ old('longitude', $area->longitude) }}" placeholder="77.2770" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 tabular-nums">
        </div>
        <div>
            <label for="f-radius" class="text-xs font-bold uppercase text-ink-900/60">Size (km) *</label>
            <input id="f-radius" name="radius_km" required inputmode="decimal" value="{{ old('radius_km', $area->radius_km) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200 tabular-nums">
        </div>
    </div>
    <p class="text-xs text-ink-500 -mt-3">The centre of the area (from Google Maps: right-click the spot and copy the numbers). PGs within "Size" km of it count as in the area. With no centre, the area is placed by the PGs whose locality has its name.</p>

    <div>
        <label for="f-aliases" class="text-xs font-bold uppercase text-ink-900/60">Other names owners type</label>
        <input id="f-aliases" name="aliases" maxlength="1000" value="{{ old('aliases', implode(', ', $area->aliases ?? [])) }}" placeholder="kalka ji, kalkaji main market" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
        <p class="text-xs text-ink-500 mt-1">Separate with commas. PGs whose locality has one of these names count as in this area, and that locality's old page sends visitors here.</p>
    </div>

    <div>
        <label for="f-intro" class="text-xs font-bold uppercase text-ink-900/60">Intro text</label>
        <textarea id="f-intro" name="intro" rows="4" maxlength="2000" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">{{ old('intro', $area->intro) }}</textarea>
        <p class="text-xs text-ink-500 mt-1">Shown under the heading of the main page. Leave empty for the automatic text (it uses the live PG count and rents). Write about the area itself: colleges, offices, metro, markets.</p>
    </div>

    <div class="pt-4 border-t border-ink-100 space-y-4">
        <div>
            <label for="f-title" class="text-xs font-bold uppercase text-ink-900/60">Google title</label>
            <input id="f-title" name="meta_title" maxlength="255" value="{{ old('meta_title', $area->meta_title) }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">
            <p class="text-xs text-ink-500 mt-1">Leave empty for the automatic one, e.g. "PG in {{ $area->name ?: 'Laxmi Nagar' }}, {{ $area->city?->name ?? 'Delhi' }}: 12 Verified PGs from ₹6,000 | Pizi". Best under 60 characters.</p>
        </div>
        <div>
            <label for="f-desc" class="text-xs font-bold uppercase text-ink-900/60">Google description</label>
            <textarea id="f-desc" name="meta_description" rows="2" maxlength="320" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-200">{{ old('meta_description', $area->meta_description) }}</textarea>
            <p class="text-xs text-ink-500 mt-1">Leave empty for the automatic one. Best 150–160 characters.</p>
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm font-semibold">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $area->is_active)) class="w-4 h-4">
        Page switched on
    </label>

    <div class="flex gap-3 pt-2">
        <button type="submit" class="px-6 py-3 bg-coral-500 hover:bg-coral-600 text-white rounded-xl font-bold">{{ $area->exists ? 'Save' : 'Add area' }}</button>
        <a href="{{ route('seo.areas.index') }}" class="px-6 py-3 bg-ink-100 rounded-xl font-bold">Cancel</a>
    </div>
</form>

@endsection
