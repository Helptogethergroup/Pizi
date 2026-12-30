@php $isEdit = isset($property); @endphp
<form method="POST" action="{{ $isEdit ? route('owner.properties.update', $property) : route('owner.properties.store') }}" enctype="multipart/form-data" class="space-y-6 bg-white p-8 rounded-2xl border border-ink-900/10">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Property name <span class="text-rose-500">*</span></label>
            <input name="name" required value="{{ old('name', $property->name ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15 outline-none focus:border-coral-500">
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">City <span class="text-rose-500">*</span></label>
            <select name="city_id" id="citySelect" required onchange="filterLocalities()" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
                @foreach($cities as $c)
                    <option value="{{ $c->id }}" @selected(old('city_id', $property->city_id ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

       <div>
    <label class="text-xs font-bold uppercase text-ink-900/60">Locality *</label>
    <div class="mt-1 flex gap-2">
        <select name="locality_id" id="localitySelect" class="flex-1 min-w-0 px-4 py-3 rounded-xl border border-ink-900/15">
            <option value="">— Select locality —</option>
            @foreach($localities as $l)
                <option value="{{ $l->id }}" data-city="{{ $l->city_id }}" @selected(old('locality_id', $property->locality_id ?? '') == $l->id)>{{ $l->name }}</option>
            @endforeach
        </select>
        <button type="button" onclick="toggleManualLocality()" class="px-3 py-2 bg-ink-950 text-cream rounded-xl text-sm font-bold whitespace-nowrap">+ New</button>
    </div>

    <div id="manualLocalityWrap" class="hidden mt-2">
        <input name="locality_name" id="manualLocality" placeholder="Type new locality name..." class="w-full px-4 py-3 rounded-xl border-2 border-coral-500 bg-coral-50">
        <p class="text-xs text-coral-700 mt-1"><i class="fa-solid fa-lightbulb fa-fw"></i> New locality will be saved automatically.</p>
    </div>
</div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">For <span class="text-rose-500">*</span></label>
            <select name="gender" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
                @foreach(['unisex' => 'Unisex', 'male' => 'Boys only', 'female' => 'Girls only'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('gender', $property->gender ?? '') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Type <span class="text-rose-500">*</span></label>
            <select name="property_type" required class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
                @foreach(['pg' => 'PG', 'hostel' => 'Hostel', 'coliving' => 'Co-living', 'flatmate' => 'Flatmate'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('property_type', $property->property_type ?? '') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </div>
    
   <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase"><i class="fa-solid fa-graduation-cap fa-fw"></i> Nearby University (Optional)</label>
        <div class="mt-1 flex gap-2">
            <select name="nearby_university_id" id="universitySelect" class="flex-1 min-w-0 px-4 py-3 rounded-xl border border-ink-900/15">
                <option value="">-- Select University --</option>
                @php
                    $universities = \DB::table('universities')->orderBy('city')->orderBy('name')->get();
                @endphp
                @foreach($universities as $uni)
                    <option value="{{ $uni->id }}" {{ old('nearby_university_id', $property->nearby_university_id ?? '') == $uni->id ? 'selected' : '' }}>
                        {{ $uni->name }} ({{ $uni->abbreviation }})
                    </option>
                @endforeach
            </select>
            <button type="button" onclick="toggleManualUniversity()" class="px-3 py-2 bg-ink-950 text-cream rounded-xl text-sm font-bold whitespace-nowrap">+ New</button>
        </div>

        <div id="manualUniversityWrap" class="hidden mt-2">
            <input name="university_name" id="manualUniversity" placeholder="Type university name..." class="w-full px-4 py-3 rounded-xl border-2 border-coral-500 bg-coral-50">
            <input name="university_abbreviation" id="manualUniversityAbbr" placeholder="Abbreviation (e.g., DU)" class="w-full px-4 py-3 rounded-xl border-2 border-coral-500 bg-coral-50 mt-2">
            <p class="text-xs text-coral-700 mt-1"><i class="fa-solid fa-lightbulb fa-fw"></i> New university will be saved automatically.</p>
        </div>
    </div>

    <script>
    function toggleManualUniversity() {
        const wrap = document.getElementById('manualUniversityWrap');
        const select = document.getElementById('universitySelect');
        
        wrap.classList.toggle('hidden');
        
        if (!wrap.classList.contains('hidden')) {
            select.disabled = true;
            select.value = '';
        } else {
            select.disabled = false;
            document.getElementById('manualUniversity').value = '';
            document.getElementById('manualUniversityAbbr').value = '';
        }
    }

    // Shows only localities belonging to the currently-selected city.
    // Was being called on city change but was never actually defined —
    // that's why the locality dropdown never filtered before.
    function filterLocalities() {
        const cityId = document.getElementById('citySelect').value;
        const localitySelect = document.getElementById('localitySelect');
        const options = localitySelect.querySelectorAll('option[data-city]');

        let selectedStillValid = false;
        options.forEach(opt => {
            const belongsToCity = opt.getAttribute('data-city') === cityId;
            opt.hidden = !belongsToCity;
            opt.disabled = !belongsToCity;
            if (belongsToCity && opt.value === localitySelect.value) {
                selectedStillValid = true;
            }
        });

        // If the previously-selected locality doesn't belong to the newly
        // selected city, clear it so a mismatched combo can't be submitted.
        if (!selectedStillValid) {
            localitySelect.value = '';
        }
    }

    function toggleManualLocality() {
        const wrap = document.getElementById('manualLocalityWrap');
        const select = document.getElementById('localitySelect');

        wrap.classList.toggle('hidden');

        if (!wrap.classList.contains('hidden')) {
            select.disabled = true;
            select.value = '';
        } else {
            select.disabled = false;
            document.getElementById('manualLocality').value = '';
        }
    }

    // Run once on load so the dropdown is correctly filtered for the
    // pre-selected city (important on the Edit page).
    document.addEventListener('DOMContentLoaded', filterLocalities);
    </script>
    
    

    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">Description</label>
        <textarea name="description" rows="4" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">{{ old('description', $property->description ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Rent (min ₹) <span class="text-rose-500">*</span></label>
            <input name="rent_min" type="number" required value="{{ old('rent_min', $property->rent_min ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Rent (max ₹) <span class="text-rose-500">*</span></label>
            <input name="rent_max" type="number" required value="{{ old('rent_max', $property->rent_max ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Deposit ₹</label>
            <input name="security_deposit" type="number" value="{{ old('security_deposit', $property->security_deposit ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div class="flex items-end pb-2">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="food_included" value="1" @checked(old('food_included', $property->food_included ?? false)) class="rounded">
                Food included
            </label>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Single sharing ₹</label>
            <input name="sharing_single" type="number" value="{{ old('sharing_single', $property->sharing_options['single'] ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Double sharing ₹</label>
            <input name="sharing_double" type="number" value="{{ old('sharing_double', $property->sharing_options['double'] ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Triple sharing ₹</label>
            <input name="sharing_triple" type="number" value="{{ old('sharing_triple', $property->sharing_options['triple'] ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
    </div>

    {{-- Extra info: food type, construction year, pet & guest policy --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Food type</label>
            <select name="food_type" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
                <option value="">— Select —</option>
                <option value="veg" @selected(old('food_type', $property->food_type ?? '') === 'veg')>Veg only</option>
                <option value="non_veg" @selected(old('food_type', $property->food_type ?? '') === 'non_veg')>Non-veg only</option>
                <option value="both" @selected(old('food_type', $property->food_type ?? '') === 'both')>Both veg & non-veg</option>
            </select>
        </div>
        <div>
            <label class="text-xs font-semibold text-ink-900/60 uppercase">Building construction year</label>
            <input name="construction_year" type="number" min="1950" max="{{ date('Y') + 1 }}" placeholder="e.g. 2018" value="{{ old('construction_year', $property->construction_year ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
        </div>
        <div class="flex flex-col justify-end gap-2 pb-2">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="pet_allowed" value="1" @checked(old('pet_allowed', $property->pet_allowed ?? false)) class="rounded">
                Pets allowed
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="guest_entry_allowed" value="1" @checked(old('guest_entry_allowed', $property->guest_entry_allowed ?? false)) class="rounded">
                Guest entry allowed
            </label>
        </div>
    </div>

    {{-- Meal timing — per meal, and which days it's served --}}
    @php $ft = old('food_timing') ?: ($property->food_timing ?? []); @endphp
    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase mb-1 block">Meal timings</label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach(['breakfast' => '🥣 Breakfast', 'lunch' => '🍛 Lunch', 'dinner' => '🍽 Dinner'] as $meal => $label)
                <div class="border border-ink-900/10 rounded-xl p-3">
                    <p class="text-sm font-semibold mb-2">{{ $label }}</p>
                    <input name="{{ $meal }}_timing" placeholder="e.g. 8-9 AM"
                           value="{{ old("{$meal}_timing", $ft[$meal]['timing'] ?? '') }}"
                           class="w-full px-3 py-2 rounded-lg border border-ink-900/15 text-sm">
                    <select name="{{ $meal }}_days" class="w-full mt-2 px-3 py-2 rounded-lg border border-ink-900/15 text-sm">
                        @php $selectedDays = old("{$meal}_days", $ft[$meal]['days'] ?? 'none'); @endphp
                        <option value="all" @selected($selectedDays === 'all')>All days</option>
                        <option value="weekdays" @selected($selectedDays === 'weekdays')>Weekdays only (Mon-Fri)</option>
                        <option value="weekends" @selected($selectedDays === 'weekends')>Weekends only (Sat-Sun)</option>
                        <option value="none" @selected($selectedDays === 'none')>Not served</option>
                    </select>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-ink-900/50 mt-1">Example: Mon–Fri breakfast + dinner only, Sat–Sun sab teen meals — bas Lunch ko "Weekends only" set kar do.</p>
    </div>

    {{-- Nearby locations — metro, hospital, market, university etc --}}
    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase mb-1 block">Nearby locations</label>
        <div id="landmarkRows" class="space-y-2">
            @php $existingLandmarks = $property->landmarks ?? collect(); @endphp
            @forelse($existingLandmarks as $lm)
                <div class="flex flex-col sm:flex-row gap-2 landmark-row">
                    <select name="landmark_id[]" class="flex-1 px-3 py-2.5 rounded-lg border border-ink-900/15 text-sm">
                        <option value="">— Select location —</option>
                        @foreach($landmarks as $l)
                            <option value="{{ $l->id }}" @selected($l->id === $lm->id)>{{ $l->name }} ({{ ucfirst($l->type) }})</option>
                        @endforeach
                    </select>
                    <input name="landmark_distance[]" type="number" step="0.1" min="0" placeholder="Distance in km (optional)"
                           value="{{ $lm->pivot->distance_km }}"
                           class="w-full sm:w-40 px-3 py-2.5 rounded-lg border border-ink-900/15 text-sm">
                    <button type="button" onclick="this.closest('.landmark-row').remove()"
                            class="px-3 py-2.5 rounded-lg border border-rose-200 text-rose-600 text-sm shrink-0">✕ Remove</button>
                </div>
            @empty
                <div class="flex flex-col sm:flex-row gap-2 landmark-row">
                    <select name="landmark_id[]" class="flex-1 px-3 py-2.5 rounded-lg border border-ink-900/15 text-sm">
                        <option value="">— Select location —</option>
                        @foreach($landmarks as $l)
                            <option value="{{ $l->id }}">{{ $l->name }} ({{ ucfirst($l->type) }})</option>
                        @endforeach
                    </select>
                    <input name="landmark_distance[]" type="number" step="0.1" min="0" placeholder="Distance in km (optional)"
                           class="w-full sm:w-40 px-3 py-2.5 rounded-lg border border-ink-900/15 text-sm">
                    <button type="button" onclick="this.closest('.landmark-row').remove()"
                            class="px-3 py-2.5 rounded-lg border border-rose-200 text-rose-600 text-sm shrink-0">✕ Remove</button>
                </div>
            @endforelse
        </div>
        <button type="button" id="addLandmarkRow" class="mt-2 text-sm font-semibold text-coral-600">+ Add another nearby location</button>
    </div>
    <script>
        document.getElementById('addLandmarkRow')?.addEventListener('click', function () {
            const rows = document.getElementById('landmarkRows');
            const first = rows.querySelector('.landmark-row');
            const clone = first.cloneNode(true);
            clone.querySelectorAll('select, input').forEach(el => el.value = '');
            rows.appendChild(clone);
        });
    </script>

    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">Address <span class="text-rose-500">*</span></label>
        <input name="address_line" required value="{{ old('address_line', $property->address_line ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
             <div><label class="text-xs font-semibold text-ink-900/60 uppercase">Landmark</label><input name="landmark" value="{{ old('landmark', $property->landmark ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15"></div>
        <div><label class="text-xs font-semibold text-ink-900/60 uppercase"><i class="fa-solid fa-car-side fa-fw"></i> Nearby Police Station</label><input name="nearby_police_station" value="{{ old('nearby_police_station', $property->nearby_police_station ?? '') }}" placeholder="e.g. Sector 24 Police Station" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15"></div>
        <div><label class="text-xs font-semibold text-ink-900/60 uppercase">Pincode</label><input name="pincode" value="{{ old('pincode', $property->pincode ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15"></div>
        <div><label class="text-xs font-semibold text-ink-900/60 uppercase">Total rooms</label><input name="total_rooms" type="number" value="{{ old('total_rooms', $property->total_rooms ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15"></div>
        <div><label class="text-xs font-semibold text-ink-900/60 uppercase">Available rooms</label><input name="available_rooms" type="number" value="{{ old('available_rooms', $property->available_rooms ?? '') }}" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15"></div>
    </div>

{{-- ===== INTERACTIVE LOCATION MAP (Leaflet - FREE) ===== --}}
<div class="md:col-span-2">
    <label class="text-xs font-bold uppercase text-ink-900/60 mb-2 block"><i class="fa-solid fa-location-dot fa-fw"></i> Property Location on Map</label>

    {{-- Search bar --}}
    <div class="flex flex-wrap gap-2 mb-3">
        <input type="text" id="mapSearchInput" placeholder="Search address / paste Google Maps coordinates..." class="flex-1 min-w-[200px] px-4 py-3 rounded-xl border border-ink-900/15 outline-none focus:border-coral-500">
        <button type="button" id="mapSearchBtn" class="px-5 py-3 bg-coral-500 text-white rounded-xl font-bold whitespace-nowrap hover:bg-coral-600"><i class="fa-solid fa-magnifying-glass fa-fw"></i> Search</button>
        <button type="button" id="mapMyLocBtn" class="px-4 py-3 bg-emerald-500 text-white rounded-xl font-bold whitespace-nowrap hover:bg-emerald-600"><i class="fa-solid fa-location-dot fa-fw"></i> My Location</button>
    </div>

    {{-- Map container --}}
    <div id="locationMap" style="height: 400px; width: 100%; border-radius: 16px; border: 2px solid #e5e7eb; position: relative; z-index:0;"></div>

    {{-- Lat/Lng display --}}
    <div class="mt-3 flex flex-wrap gap-2 items-center">
        <div class="text-xs text-ink-900/60">
            <strong>Selected:</strong>
            <span id="latDisplay">--</span>, <span id="lngDisplay">--</span>
        </div>
        <div class="flex-1"></div>
        <a id="openInGmaps" href="#" target="_blank" rel="noreferrer" class="hidden text-xs px-3 py-1 bg-blue-50 border border-blue-300 text-blue-700 rounded-lg font-bold hover:bg-blue-100">
            <i class="fa-solid fa-map fa-fw"></i> Open in Google Maps
        </a>
    </div>

    {{-- Helper instructions --}}
    <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
        <strong><i class="fa-solid fa-lightbulb fa-fw"></i> How to set location:</strong>
        <ul class="list-disc ml-5 mt-1 space-y-0.5">
            <li><strong>Drag the marker</strong> to the exact spot (most accurate)</li>
            <li>Or type an address and click <strong>Search</strong></li>
            <li>Or paste Google Maps coordinates like <code>28.5512, 77.2588</code></li>
            <li>Or click <strong>My Location</strong> if you are at the PG right now</li>
        </ul>
    </div>

    {{-- Hidden lat/lng - These ACTUALLY save to DB --}}
    <input type="hidden" name="latitude" id="latInput" value="{{ old('latitude', $property->latitude ?? '') }}">
    <input type="hidden" name="longitude" id="lngInput" value="{{ old('longitude', $property->longitude ?? '') }}">
</div>

    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">Amenities</label>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mt-2">
            @php $selected = isset($property) ? $property->amenities->pluck('id')->toArray() : []; @endphp
            @foreach($amenities as $a)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="amenities[]" value="{{ $a->id }}" @checked(in_array($a->id, old('amenities', $selected))) class="rounded">
                    <span>{{ $a->icon }} {{ $a->name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Pictures: when editing, each can be deleted here. --}}
    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">Cover image</label>
        @if(isset($property) && $property->exists && $property->cover_image)
            <div id="coverCurrent" class="mt-2 flex items-start gap-3">
                <img src="{{ $property->cover_url }}" class="w-32 h-24 rounded-lg object-cover" alt="">
                <button type="button" id="deleteCoverBtn"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg bg-rose-600 hover:bg-rose-700 text-white">
                    <i class="fa-solid fa-trash fa-fw"></i> Delete this image
                </button>
            </div>
        @endif
        <p id="coverMsg" class="hidden text-xs mt-2 text-emerald-700"></p>
        <input type="file" name="cover_image" accept="image/*" class="w-full mt-2">
    </div>

    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">Gallery images (multiple)</label>
        @if(isset($property) && $property->exists)
            @php($galleryImages = $property->images()->orderBy('display_order')->get())
            @if($galleryImages->count())
                <div id="galleryTools" class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                    <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer">
                        <input type="checkbox" id="galleryAll" class="w-4 h-4"> Select all
                    </label>
                    <button type="button" id="deleteGalleryBtn" disabled
                        class="px-3 py-1.5 font-bold rounded-lg bg-rose-600 hover:bg-rose-700 text-white disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-trash fa-fw"></i> Delete selected (<span id="galleryCount">0</span>)
                    </button>
                </div>
                <div id="galleryGrid" class="mt-2 grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 gap-2">
                    @foreach($galleryImages as $img)
                        <label class="relative block cursor-pointer" data-img="{{ $img->id }}">
                            <img src="{{ $img->url }}" class="w-full h-20 object-cover rounded-lg border border-ink-900/10" alt="">
                            <input type="checkbox" value="{{ $img->id }}" class="gallery-pick absolute top-1.5 left-1.5 w-4 h-4">
                        </label>
                    @endforeach
                </div>
            @endif
            <p id="galleryMsg" class="hidden text-xs mt-2 text-emerald-700"></p>
        @endif
        <input type="file" name="images[]" accept="image/*" multiple class="w-full mt-2">
    </div>

    @if(isset($property) && $property->exists)
    <script>
    (function () {
        const csrf = '{{ csrf_token() }}';
        const send = (url, method, body) => fetch(url, {
            method,
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'},
            body: body ? JSON.stringify(body) : null,
        }).then(r => { if (!r.ok) throw new Error('failed'); return r.json(); });
        const note = (id, text) => { const el = document.getElementById(id); if (el) { el.textContent = text; el.classList.remove('hidden'); } };

        // one cover picture
        const coverBtn = document.getElementById('deleteCoverBtn');
        if (coverBtn) coverBtn.addEventListener('click', function () {
            if (!confirm('Delete the cover image? This cannot be undone.')) return;
            coverBtn.disabled = true;
            send(@json(route('owner.properties.cover.delete', $property)), 'DELETE')
                .then(() => {
                    document.getElementById('coverCurrent').remove();
                    note('coverMsg', 'Cover image deleted. Choose a new file below if you want one.');
                })
                .catch(() => { coverBtn.disabled = false; alert('Could not delete the image. Please try again.'); });
        });

        // many gallery pictures
        const grid = document.getElementById('galleryGrid');
        if (grid) {
            const delBtn = document.getElementById('deleteGalleryBtn');
            const all = document.getElementById('galleryAll');
            const count = document.getElementById('galleryCount');
            const picks = () => Array.from(grid.querySelectorAll('.gallery-pick'));
            const refresh = () => {
                const n = picks().filter(c => c.checked).length;
                count.textContent = n;
                delBtn.disabled = n === 0;
                all.checked = n > 0 && n === picks().length;
            };
            grid.addEventListener('change', refresh);
            all.addEventListener('change', () => { picks().forEach(c => c.checked = all.checked); refresh(); });
            delBtn.addEventListener('click', function () {
                const ids = picks().filter(c => c.checked).map(c => c.value);
                if (!ids.length) return;
                if (!confirm('Delete ' + ids.length + ' selected image' + (ids.length > 1 ? 's' : '') + '? This cannot be undone.')) return;
                delBtn.disabled = true;
                send(@json(route('owner.properties.gallery.delete', $property)), 'POST', {ids})
                    .then(res => {
                        (res.deleted || []).forEach(id => {
                            const el = grid.querySelector('[data-img="' + id + '"]');
                            if (el) el.remove();
                        });
                        refresh();
                        note('galleryMsg', (res.deleted || []).length + ' image(s) deleted.');
                        if (!picks().length) document.getElementById('galleryTools').remove();
                    })
                    .catch(() => { refresh(); alert('Could not delete the images. Please try again.'); });
            });
        }
    })();
    </script>
    @endif

    <div>
        <label class="text-xs font-semibold text-ink-900/60 uppercase">House rules</label>
        <textarea name="rules" rows="3" class="w-full mt-1 px-4 py-3 rounded-xl border border-ink-900/15">{{ old('rules', $property->rules ?? '') }}</textarea>
    </div>

    <div class="flex gap-3">
        <button class="px-8 py-3 bg-coral-500 text-white rounded-xl font-bold">{{ $isEdit ? 'Update property' : 'Submit for verification' }}</button>
        <a href="{{ route('owner.properties.index') }}" class="px-6 py-3 rounded-xl border border-ink-900/15 font-semibold">Cancel</a>
    </div>

    {{-- ===== LEAFLET MAP (FREE - OpenStreetMap) ===== --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
    (function () {
        var map, marker;

        function ready(fn) {
            if (document.readyState !== 'loading') fn();
            else document.addEventListener('DOMContentLoaded', fn);
        }

        function updateCoords(lat, lng) {
            document.getElementById('latInput').value = lat.toFixed(6);
            document.getElementById('lngInput').value = lng.toFixed(6);
            var latDisp = document.getElementById('latDisplay');
            var lngDisp = document.getElementById('lngDisplay');
            if (latDisp) latDisp.textContent = lat.toFixed(6);
            if (lngDisp) lngDisp.textContent = lng.toFixed(6);
            var gmapsLink = document.getElementById('openInGmaps');
            if (gmapsLink) {
                gmapsLink.href = 'https://www.google.com/maps?q=' + lat + ',' + lng;
                gmapsLink.classList.remove('hidden');
            }
        }

        function isValidIndiaCoord(lat, lng) {
            return lat >= 6 && lat <= 38 && lng >= 68 && lng <= 98;
        }

        function extractCoords(text) {
            var m, lat, lng;
            m = text.match(/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/);              if (m) { lat = +m[1]; lng = +m[2]; if (isValidIndiaCoord(lat, lng)) return [lat, lng]; }
            m = text.match(/[?&](?:q|query|ll|center)=(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/); if (m) { lat = +m[1]; lng = +m[2]; if (isValidIndiaCoord(lat, lng)) return [lat, lng]; }
            m = text.match(/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/);          if (m) { lat = +m[1]; lng = +m[2]; if (isValidIndiaCoord(lat, lng)) return [lat, lng]; }
            m = text.match(/^\s*(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/); if (m) { lat = +m[1]; lng = +m[2]; if (isValidIndiaCoord(lat, lng)) return [lat, lng]; }
            return null;
        }

        function setPin(lat, lng, zoom, popup) {
            map.setView([lat, lng], zoom || 17);
            marker.setLatLng([lat, lng]);
            updateCoords(lat, lng);
            if (popup) marker.bindPopup(popup).openPopup();
        }

        function doSearch() {
            var raw = (document.getElementById('mapSearchInput').value || '').trim();
            if (!raw) { alert('Type an address, or paste Google Maps coordinates'); return; }

            var c = extractCoords(raw);
            if (c) { setPin(c[0], c[1], 17, '📍 Pinned from coordinates'); return; }

            if (/^https?:\/\//i.test(raw)) {
                // Any Google Maps link (short share.google / maps.app.goo.gl,
                // or a full one) — resolve it server-side, since a browser
                // can't follow the short link's redirect itself (CORS).
                var linkBtn = document.getElementById('mapSearchBtn');
                var linkOrig = linkBtn.innerHTML; linkBtn.innerHTML = '⏳ Opening link...'; linkBtn.disabled = true;
                fetch('{{ route('map.resolve') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}' },
                    body: JSON.stringify({ url: raw })
                })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        linkBtn.innerHTML = linkOrig; linkBtn.disabled = false;
                        if (d.success) { setPin(d.lat, d.lng, 17, '📍 Pinned from Google Maps link'); }
                        else { alert(d.message || 'Could not read that link. Try dragging the marker instead.'); }
                    })
                    .catch(function () {
                        linkBtn.innerHTML = linkOrig; linkBtn.disabled = false;
                        alert('Could not open that link. Try dragging the marker instead.');
                    });
                return;
            }

            var btn = document.getElementById('mapSearchBtn');
            var orig = btn.innerHTML; btn.innerHTML = '⏳ Searching...'; btn.disabled = true;
            var url = 'https://nominatim.openstreetmap.org/search?format=json&countrycodes=in&limit=1&q=' + encodeURIComponent(raw + ', India');
            fetch(url, { headers: { 'Accept-Language': 'en' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    btn.innerHTML = orig; btn.disabled = false;
                    if (!d.length) { alert('Location not found. Try a more specific address — or just drag the marker.'); return; }
                    setPin(parseFloat(d[0].lat), parseFloat(d[0].lon), 17, '📍 ' + d[0].display_name.substring(0, 90));
                })
                .catch(function () { btn.innerHTML = orig; btn.disabled = false; alert('Search failed. Drag the marker manually.'); });
        }

        function doMyLocation() {
            if (!navigator.geolocation) { alert('Geolocation not supported'); return; }
            var btn = document.getElementById('mapMyLocBtn');
            var orig = btn.innerHTML; btn.innerHTML = '⏳...'; btn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                function (p) { btn.innerHTML = orig; btn.disabled = false; setPin(p.coords.latitude, p.coords.longitude, 17, '📍 Your current location'); },
                function () { btn.innerHTML = orig; btn.disabled = false; alert('Could not get location. Please allow location access in the browser.'); }
            );
        }

        ready(function () {
            var el = document.getElementById('locationMap');
            if (!el || typeof L === 'undefined') { return; }

            var lat = parseFloat(document.getElementById('latInput').value) || 28.6139;
            var lng = parseFloat(document.getElementById('lngInput').value) || 77.2090;

            map = L.map('locationMap').setView([lat, lng], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);

            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.bindPopup('🏠 Drag me to your PG location').openPopup();
            marker.on('dragend', function () { var pos = marker.getLatLng(); updateCoords(pos.lat, pos.lng); });
            map.on('click', function (e) { marker.setLatLng(e.latlng); updateCoords(e.latlng.lat, e.latlng.lng); });

            setTimeout(function () { map.invalidateSize(); }, 300);

            if (document.getElementById('latInput').value) updateCoords(lat, lng);

            document.getElementById('mapSearchBtn').addEventListener('click', doSearch);
            document.getElementById('mapMyLocBtn').addEventListener('click', doMyLocation);
            document.getElementById('mapSearchInput').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } });
        });
    })();
    </script>

    {{-- Jump to whichever field failed validation and show the exact
         reason right next to it, instead of only a generic banner at top. --}}
    @if($errors->any())
    <script>
    (function () {
        const errors = @json($errors->messages());
        let firstField = null;
        Object.keys(errors).forEach(function (key) {
            const base = key.split('.')[0];
            const field = document.querySelector('[name="' + base + '"]') || document.querySelector('[name="' + base + '[]"]');
            if (!field) return;
            field.classList.add('border-rose-500', 'ring-1', 'ring-rose-500');
            const msg = document.createElement('p');
            msg.className = 'text-rose-600 text-xs mt-1 font-semibold';
            msg.textContent = errors[key][0];
            field.insertAdjacentElement('afterend', msg);
            if (!firstField) firstField = field;
        });
        if (firstField) {
            firstField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstField.focus();
        }
    })();
    </script>
    @endif

</form>