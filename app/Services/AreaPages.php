<?php

namespace App\Services;

use App\Models\City;
use App\Models\Landmark;
use App\Models\Locality;
use App\Models\Property;
use App\Models\SeoArea;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Local SEO pages: "PG in Laxmi Nagar, Delhi", "Boys PG in Laxmi Nagar, Delhi", "Girls PG in Noida", ...
 *
 * A PG is "in" an area when its locality carries the area's name (or one of its other names), or when its place on
 * the map (App\Services\PgLocation) is within the area's radius. PGs a little further away are listed as "near".
 * Owners type their own locality names, so one place often has several localities ("Sector 126", "sec 126 noida");
 * each of those pages is sent on to the one area page.
 *
 * A page is only offered to Google (sitemap, links, no noindex) when it has real PGs to show. The rest still open,
 * listing the nearest PGs, but are kept out of the index until a PG is listed there.
 */
class AreaPages
{
    private const CACHE_KEY = 'area-pages:v1';
    private const CACHE_SECONDS = 900;

    /** PGs this far from an area are listed as "near" it. */
    public const NEAR_KM = 5.0;
    /** An area page is indexed with a PG inside it, or with this many PGs within INDEX_KM. */
    private const INDEX_KM = 3.0;
    private const INDEX_MIN = 2;
    /** A locality whose PGs all lie this close to an area (beyond its radius) is sent to that area's page. */
    private const GEO_SLACK_KM = 1.0;

    public const GENDERS = ['male' => 'Boys', 'female' => 'Girls'];

    private ?array $index = null;

    /** "1 PG", "3 PGs", "2 boys PGs" (Str::plural would write "PGS"). */
    public static function plural(string $word, int|float $n): string
    {
        return $word . ((int) $n === 1 ? '' : 's');
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY . ':' . self::fingerprint());
    }

    /**
     * A short code that changes whenever anything the area list is built from changes: a PG going live
     * or coming down, moving, changing boys/girls or locality, or an area being edited. It is part of the
     * cache key, so the pages show a change at once, whichever screen or app made it. View counts are left out.
     */
    private static function fingerprint(): string
    {
        $pg = Property::active()->toBase()->selectRaw('COUNT(*) n, SUM(id) ids, SUM(ROUND(COALESCE(latitude, 0) * 100000)) lat, SUM(ROUND(COALESCE(longitude, 0) * 100000)) lng, SUM(COALESCE(locality_id, 0) * id) loc, SUM(city_id * id) city, SUM(CASE gender WHEN \'male\' THEN id WHEN \'female\' THEN id * 7 ELSE id * 13 END) gender')->first();
        $areas = SeoArea::toBase()->selectRaw('COUNT(*) n, MAX(updated_at) at')->first();

        return md5(json_encode([$pg, $areas]));
    }

    /* ==================================================================== public pages */

    /** The data for the area page view (resources/views/public/area.blade.php). */
    public function areaPage(SeoArea $area, ?string $gender = null): array
    {
        $ix = $this->index();
        $a = $ix['areas'][$area->id] ?? ['centre' => null, 'in' => [], 'near' => []];
        $city = $area->city;

        $in = $this->load($a['in'], $gender);
        $near = $this->load($a['near'], $gender)->take(12)->values();

        return $this->compose([
            'kind' => 'area',
            'gender' => $gender,
            'place' => $area->name,
            'city' => $city,
            'area' => $area,
            'pincode' => $area->pincode ?: $this->commonPincode($in),
            'centre' => $a['centre'],
            'in' => $in,
            'near' => $near,
            'indexable' => $this->areaIndexable($area->id, $gender),
            'intro' => $gender ? null : $area->intro,
            'meta_title' => $gender ? null : $area->meta_title,
            'meta_description' => $gender ? null : $area->meta_description,
        ]);
    }

    /** "Boys PG in Delhi" / "Girls PG in Noida". */
    public function cityGenderPage(City $city, string $gender): array
    {
        $ids = collect($this->index()['pg'])->filter(fn ($r) => $r['city_id'] === $city->id)->map(fn () => null)->all();
        $in = $this->load($ids, $gender, 'popular');

        return $this->compose([
            'kind' => 'city',
            'gender' => $gender,
            'place' => $city->name,
            'city' => $city,
            'area' => null,
            'pincode' => null,
            'centre' => null,
            'in' => $in,
            'near' => collect(),
            'indexable' => $this->cityIndexable($city->id, $gender),
            'intro' => null,
            'meta_title' => null,
            'meta_description' => null,
        ]);
    }

    /** An owner's locality that is not one of our areas (and not close to one): its own page, as before. */
    public function localityPage(Locality $locality): array
    {
        $ix = $this->index();
        $ids = collect($ix['pg'])->filter(fn ($r) => $r['locality_id'] === $locality->id)->map(fn () => null)->all();
        $in = $this->load($ids, null);
        $centre = $this->centreOf(array_keys($ids), $ix['pg']);
        $near = collect();
        if ($centre) {
            $nearIds = [];
            foreach ($ix['pg'] as $id => $r) {
                if (!isset($ids[$id]) && $r['lat'] !== null && $r['place'] !== 'city'
                    && ($d = $this->km($centre, [$r['lat'], $r['lng']])) <= self::NEAR_KM) {
                    $nearIds[$id] = round($d, 1);
                }
            }
            $near = $this->load($nearIds, null)->take(12)->values();
        }

        return $this->compose([
            'kind' => 'locality',
            'gender' => null,
            'place' => Str::squish($locality->name),
            'city' => $locality->city,
            'area' => null,
            'pincode' => $this->commonPincode($in),
            'centre' => $centre,
            'in' => $in,
            'near' => $near,
            // a locality typed by an owner has a code at the end of its address ("alipur-Qbcv"): never indexed
            'indexable' => $in->isNotEmpty() && $locality->slug === Str::slug($locality->name),
            'intro' => $locality->description,
            'meta_title' => $locality->meta_title,
            'meta_description' => $locality->meta_description,
        ]);
    }

    /** The area page an owner's locality belongs to, if any (its name, or all its PGs lie in the area). */
    public function areaForLocality(Locality $locality): ?SeoArea
    {
        $id = $this->index()['loc_area'][$locality->id] ?? null;
        if ($id) {
            return SeoArea::with('city')->where('is_active', true)->find($id);
        }
        // a locality with no live PG is matched by its name only
        $areas = SeoArea::with('city')->where('is_active', true)->where('city_id', $locality->city_id)->get();

        return $this->matchByName($locality->name, $locality->city?->slug, $areas);
    }

    /** Where a PG's locality link should point: its area page when it has one. */
    public function localityUrl(?Locality $locality, ?City $city): ?string
    {
        if (!$locality) {
            return null;
        }
        $citySlug = $city?->slug ?? $locality->city?->slug ?? 'delhi';
        $areaId = $this->index()['loc_area'][$locality->id] ?? null;
        $slug = $areaId ? ($this->index()['area_slugs'][$areaId] ?? null) : null;

        return route('locality.show', [$citySlug, $slug ?? $locality->slug]);
    }

    /**
     * Of these owners' localities, the ones that keep their own indexed page: not part of one of our areas,
     * with a clean address (no code at the end) and a live PG.
     */
    public function legacyIndexable(Collection $localities): Collection
    {
        $ix = $this->index();
        $areas = SeoArea::where('is_active', true)->get()->groupBy('city_id');
        $withPg = collect($ix['pg'])->pluck('locality_id')->filter()->flip();

        return $localities->filter(function (Locality $l) use ($ix, $areas, $withPg) {
            $cityAreas = $areas[$l->city_id] ?? collect();

            return isset($withPg[$l->id])
                && $l->slug === Str::slug($l->name)
                && !isset($ix['loc_area'][$l->id])
                && !$cityAreas->contains('slug', $l->slug)
                && !$this->matchByName($l->name, $l->city?->slug, $cityAreas);
        })->values();
    }

    public function areaIndexable(int $areaId, ?string $gender = null): bool
    {
        $a = $this->index()['areas'][$areaId] ?? null;
        if (!$a) {
            return false;
        }
        $pg = $this->index()['pg'];
        $close = $a['in'] + array_filter($a['near'], fn ($km) => $km <= self::INDEX_KM);
        if ($gender) {
            // a Boys page needs a boys-only PG (a co-living one alone would give the same list as the main page)
            return count(array_filter(array_keys($close), fn ($id) => ($pg[$id]['gender'] ?? null) === $gender)) >= 1;
        }

        return count($a['in']) >= 1 || count($close) >= self::INDEX_MIN;
    }

    public function cityIndexable(int $cityId, string $gender): bool
    {
        foreach ($this->index()['pg'] as $r) {
            if ($r['city_id'] === $cityId && $r['gender'] === $gender) {
                return true;
            }
        }

        return false;
    }

    /**
     * The areas of a city that have a page worth showing, most PGs first:
     * [['area' => SeoArea, 'count' => int, 'url' => string]]. With a gender, only areas with that gender's page.
     */
    public function cityAreas(City $city, ?string $gender = null): Collection
    {
        $ix = $this->index();

        return SeoArea::where('city_id', $city->id)->where('is_active', true)->orderBy('name')->get()
            ->filter(fn (SeoArea $a) => $this->areaIndexable($a->id, $gender))
            ->map(fn (SeoArea $a) => [
                'area' => $a,
                'count' => $this->countFor(array_keys($ix['areas'][$a->id]['in'] ?? []), $gender),
                'url' => $this->url($city->slug, $a->slug, $gender),
            ])
            ->sortByDesc('count')->values();
    }

    /** Every area page worth indexing, for the sitemap and the locations page: [city_id => [[area, count, boys, girls]]]. */
    public function allIndexable(): Collection
    {
        $ix = $this->index();

        return SeoArea::with('city')->where('is_active', true)->orderBy('name')->get()
            ->filter(fn (SeoArea $a) => $a->city && $this->areaIndexable($a->id))
            ->map(fn (SeoArea $a) => [
                'area' => $a,
                'count' => count($ix['areas'][$a->id]['in'] ?? []),
                'near' => count($ix['areas'][$a->id]['near'] ?? []),
                'boys' => $this->areaIndexable($a->id, 'male'),
                'girls' => $this->areaIndexable($a->id, 'female'),
            ])
            ->groupBy(fn ($row) => $row['area']->city_id);
    }

    /** For the SEO panel: how many PGs each area has, and whether its pages are live. [area_id => [...]] */
    public function panelStats(): array
    {
        $out = [];
        foreach ($this->index()['areas'] as $id => $a) {
            $out[$id] = [
                'in' => count($a['in']),
                'near' => count($a['near']),
                'has_centre' => (bool) $a['centre'],
                'live' => $this->areaIndexable($id),
                'boys' => $this->areaIndexable($id, 'male'),
                'girls' => $this->areaIndexable($id, 'female'),
            ];
        }

        return $out;
    }

    public function url(string $citySlug, ?string $areaSlug = null, ?string $gender = null): string
    {
        if ($gender === 'male') {
            return $areaSlug ? route('area.boys', [$citySlug, $areaSlug]) : route('city.boys', $citySlug);
        }
        if ($gender === 'female') {
            return $areaSlug ? route('area.girls', [$citySlug, $areaSlug]) : route('city.girls', $citySlug);
        }

        return $areaSlug ? route('locality.show', [$citySlug, $areaSlug]) : route('city.show', $citySlug);
    }

    /* ==================================================================== page content */

    private function compose(array $v): array
    {
        $city = $v['city'];
        $gender = $v['gender'];
        $word = $gender ? self::GENDERS[$gender] . ' PG' : 'PG';
        $place = $v['place'];
        $in = $v['in'];
        $near = $v['near'];
        $isCity = $v['kind'] === 'city';
        $where = $isCity ? $place : $place . ', ' . $city->name;

        // the figures are taken from the PGs inside the area, or, with none there, from the ones near it
        $basis = $in->isNotEmpty() ? $in : $near;
        $count = $in->count();
        $rents = $basis->pluck('rent_min')->map(fn ($r) => (float) $r)->filter(fn ($r) => $r > 0)->sort()->values();
        $stats = [
            'count' => $count,
            'near' => $near->count(),
            'from' => $rents->first(),
            'typical' => $rents->isNotEmpty() ? $rents[intdiv($rents->count() - 1, 2)] : null,
            'boys' => $basis->where('gender', 'male')->count(),
            'girls' => $basis->where('gender', 'female')->count(),
            'coed' => $basis->where('gender', 'unisex')->count(),
            'food' => $basis->where('food_included', true)->count(),
            'verified' => $basis->where('is_verified', true)->count(),
            'basis' => $basis->count(),
            'basis_is_near' => $in->isEmpty() && $near->isNotEmpty(),
        ];
        $v['sharing'] = $this->sharingFrom($basis);
        $v['amenities'] = $this->topAmenities($basis);
        $v['stats'] = $stats;

        $v['word'] = $word;
        $v['h1_lead'] = $word . ' in';
        $v['word_lower'] = $gender ? strtolower(self::GENDERS[$gender]) . ' PG' : 'PG';
        $v['links'] = $this->genderLinks($v);
        $v['landmarks'] = $this->landmarksNear($v['centre'], $isCity ? $city : null);
        $v['nearby_areas'] = $this->nearbyAreas($v);
        $v['breadcrumbs'] = $this->breadcrumbs($v);
        $v['faqs'] = $this->faqs($v, $where);
        $v['auto_intro'] = $this->autoIntro($v, $where);

        $from = $stats['from'] ? ' from ₹' . number_format($stats['from']) : '';
        if ($v['meta_title']) {
            $v['title'] = $v['meta_title'];
        } elseif ($count > 0) {
            $v['title'] = "{$word} in {$where}: {$count} PG" . ($count === 1 ? '' : 's') . "{$from} | Pizi";
        } else {
            $v['title'] = "{$word} in {$where} | PGs Nearby | Pizi";
        }
        $pin = $v['pincode'] ? " (PIN {$v['pincode']})" : '';
        if ($v['meta_description']) {
            $v['description'] = $v['meta_description'];
        } elseif ($count > 0) {
            $food = $stats['food'] ? ", {$stats['food']} with food" : '';
            $v['description'] = "{$count} " . self::plural($word, $count) . " in {$where}{$pin}. Rent{$from}/month{$food}. Real photos, zero brokerage and a free site visit on Pizi.";
        } else {
            $v['description'] = "Looking for a " . $v['word_lower'] . " in {$where}{$pin}? See {$stats['near']} PGs within " . (int) self::NEAR_KM . " km{$from}/month. Zero brokerage, free site visit on Pizi.";
        }

        return $v;
    }

    private function autoIntro(array $v, string $where): string
    {
        $s = $v['stats'];
        $word = $v['word_lower'];
        $pin = $v['pincode'] ? " (PIN {$v['pincode']})" : '';
        if ($s['count'] > 0) {
            $mix = [];
            if (!$v['gender']) {
                $s['boys'] && $mix[] = "{$s['boys']} for boys";
                $s['girls'] && $mix[] = "{$s['girls']} for girls";
                $s['coed'] && $mix[] = "{$s['coed']} co-living";
            }
            $text = "Looking for a {$word} in {$where}{$pin}? Pizi lists {$s['count']} " . self::plural('PG', $s['count'])
                . ($v['kind'] === 'city' ? '' : ' in and around ' . $v['place'])
                . ($mix ? ' (' . implode(', ', $mix) . ')' : '') . '.'
                . ($s['verified'] ? ' ' . ($s['verified'] === $s['count'] ? ($s['count'] === 1 ? 'It is' : 'All of them are') : $s['verified'] . ' of them ' . ($s['verified'] === 1 ? 'is' : 'are')) . ' verified by Pizi.' : '');
        } elseif ($s['near'] > 0) {
            $text = "There is no {$word} listed right inside {$v['place']}{$pin} yet, so here are the {$s['near']} nearest PGs, all within " . (int) self::NEAR_KM . ' km.';
        } else {
            return "We don't have a {$word} listed in {$where} yet. Tell us what you need and our team will find you one.";
        }
        if ($s['from']) {
            $text .= ' Rents start at ₹' . number_format($s['from']) . ' a month';
            $text .= $s['food'] ? ", and {$s['food']} of them " . ($s['food'] === 1 ? 'includes' : 'include') . ' meals.' : '.';
        }

        return $text . ' Every listing shows the rent, photos and house rules, and you can book a free site visit with no brokerage.';
    }

    private function faqs(array $v, string $where): array
    {
        $s = $v['stats'];
        $word = $v['word'];
        $lower = $v['word_lower'];
        $place = $v['place'];
        $faqs = [];

        if ($s['count'] > 0) {
            $faqs[] = ["How many {$lower}s are there in {$place}?",
                "Pizi lists {$s['count']} " . self::plural($lower, $s['count']) . " in {$where}" . ($v['pincode'] ? " (PIN {$v['pincode']})" : '') . '. The list on this page is always up to date.'];
        } elseif ($s['near'] > 0) {
            $faqs[] = ["Is there a {$lower} in {$place}?",
                "No {$lower} is listed right inside {$place} yet. This page shows the {$s['near']} nearest PGs, all within " . (int) self::NEAR_KM . ' km, with the distance for each.'];
        }

        if ($s['from']) {
            $a = "Rents start at ₹" . number_format($s['from']) . ' a month';
            if ($s['typical'] && $s['typical'] > $s['from']) {
                $a .= ', and most PGs here start at about ₹' . number_format($s['typical']);
            }
            $parts = [];
            foreach (['single' => 'a single room', 'double' => 'double sharing', 'triple' => 'triple sharing'] as $k => $label) {
                if (!empty($v['sharing'][$k])) {
                    $parts[] = "{$label} from ₹" . number_format($v['sharing'][$k]);
                }
            }
            $faqs[] = ["What is the rent of a {$lower} in {$place}?", $a . '.' . ($parts ? ' ' . ucfirst(implode(', ', $parts)) . '.' : '')];
        }

        if ($s['basis'] > 0 && $s['food'] > 0) {
            $faqs[] = ["Are there {$lower}s with food in {$place}?",
                "Yes. {$s['food']} of the {$s['basis']} PGs " . ($s['basis_is_near'] ? 'near' : 'in') . " {$place} include meals in the rent. Each listing says which meals are served."];
        }

        if (!$v['gender'] && ($s['boys'] || $s['girls'] || $s['coed'])) {
            $mix = [];
            $s['boys'] && $mix[] = "{$s['boys']} for boys only";
            $s['girls'] && $mix[] = "{$s['girls']} for girls only";
            $s['coed'] && $mix[] = "{$s['coed']} co-living PGs that take both";
            $faqs[] = ["Is there a boys PG or a girls PG in {$place}?", 'Of the PGs listed here, ' . implode(', ', $mix) . '.'];
        } elseif ($v['gender'] && $s['coed']) {
            $only = $v['gender'] === 'male' ? $s['boys'] : $s['girls'];
            $who = $v['gender'] === 'male' ? 'boys' : 'girls';
            $faqs[] = ["Are these PGs only for {$who}?",
                "{$only} of them are for {$who} only. The other {$s['coed']} are co-living PGs that take both boys and girls; each listing says so."];
        }

        $faqs[] = ['Do I pay any brokerage to book a PG on Pizi?',
            'No. Pizi charges tenants no brokerage. You can talk to the PG and see it on a free site visit before you pay anything.'];
        $faqs[] = ["How do I visit a {$lower} in {$place}?",
            'Open a PG on this page and tap "Book free site visit", or leave your number in the form below. Our team calls you back, usually within 30 minutes, and fixes the visit.'];

        return $faqs;
    }

    private function genderLinks(array $v): array
    {
        $city = $v['city'];
        $area = $v['area'];
        $links = [];
        if ($v['kind'] === 'locality') {
            return $links;
        }
        $links[] = ['label' => 'All PGs', 'url' => $this->url($city->slug, $area?->slug), 'active' => !$v['gender']];
        foreach (self::GENDERS as $g => $label) {
            $ok = $area ? $this->areaIndexable($area->id, $g) : $this->cityIndexable($city->id, $g);
            if ($ok || $v['gender'] === $g) {
                $links[] = ['label' => "{$label} PG", 'url' => $this->url($city->slug, $area?->slug, $g), 'active' => $v['gender'] === $g];
            }
        }

        return count($links) > 1 ? $links : [];
    }

    private function breadcrumbs(array $v): array
    {
        $city = $v['city'];
        $crumbs = [['Home', route('home')], ["PG in {$city->name}", route('city.show', $city->slug)]];
        if ($v['gender'] && $v['kind'] === 'area' && $this->cityIndexable($city->id, $v['gender'])) {
            $crumbs[] = ["{$v['word']} in {$city->name}", $this->url($city->slug, null, $v['gender'])];
        }
        if ($v['kind'] === 'city') {
            $crumbs[] = ["{$v['word']} in {$city->name}", null];
        } else {
            $crumbs[] = [$v['place'], null];
        }

        return $crumbs;
    }

    /** Other area pages close by (for a city page: the city's areas), each with its PG count. */
    private function nearbyAreas(array $v): Collection
    {
        $gender = $v['gender'];
        if ($v['kind'] === 'city') {
            return $this->cityAreas($v['city'], $gender)->take(40)
                ->map(fn ($r) => ['name' => $r['area']->name, 'pincode' => $r['area']->pincode, 'count' => $r['count'], 'km' => null, 'url' => $r['url']]);
        }
        if (!$v['centre']) {
            return collect();
        }
        $ix = $this->index();
        $rows = [];
        foreach (SeoArea::with('city')->where('is_active', true)->get() as $a) {
            $c = $ix['areas'][$a->id]['centre'] ?? null;
            if (!$c || !$a->city || ($v['area'] && $a->id === $v['area']->id)) {
                continue;
            }
            $km = $this->km($v['centre'], $c);
            if ($km > 10 || !$this->areaIndexable($a->id, $gender)) {
                continue;
            }
            $rows[] = [
                'name' => $a->name . ($a->city_id !== $v['city']->id ? ', ' . $a->city->name : ''),
                'pincode' => $a->pincode,
                'count' => $this->countFor(array_keys($ix['areas'][$a->id]['in']), $gender),
                'km' => round($km, 1),
                'url' => $this->url($a->city->slug, $a->slug, $gender),
            ];
        }

        return collect($rows)->sortBy('km')->take(12)->values();
    }

    private function landmarksNear(?array $centre, ?City $city): Collection
    {
        $q = Landmark::where('is_active', true);
        if ($city) {
            return $q->where('city_id', $city->id)->orderBy('display_order')->orderBy('name')->take(8)->get();
        }
        if (!$centre) {
            return collect();
        }

        return $q->whereNotNull('latitude')->whereNotNull('longitude')->get()
            ->map(function (Landmark $l) use ($centre) {
                $l->setAttribute('distance_km', round($this->km($centre, [(float) $l->latitude, (float) $l->longitude]), 1));

                return $l;
            })
            ->filter(fn ($l) => $l->distance_km <= self::NEAR_KM)->sortBy('distance_km')->take(6)->values();
    }

    private function sharingFrom(Collection $props): array
    {
        $out = [];
        foreach ($props as $p) {
            $opts = $p->sharing_options;
            if (is_string($opts)) {
                $opts = json_decode($opts, true);
            }
            foreach (['single', 'double', 'triple'] as $k) {
                $price = is_array($opts) ? (float) ($opts[$k] ?? 0) : 0;
                if ($price > 0 && (!isset($out[$k]) || $price < $out[$k])) {
                    $out[$k] = $price;
                }
            }
        }

        return $out;
    }

    private function topAmenities(Collection $props): array
    {
        if ($props->isEmpty()) {
            return [];
        }
        $props->loadMissing('amenities');

        return $props->flatMap(fn ($p) => $p->amenities->pluck('name'))->countBy()->sortDesc()->take(8)->keys()->all();
    }

    private function commonPincode(Collection $props): ?string
    {
        $pins = $props->pluck('pincode')->map(fn ($p) => preg_replace('/\D/', '', (string) $p))
            ->filter(fn ($p) => strlen($p) === 6)->countBy()->sortDesc();

        // a PIN written on at least two of the PGs, and by most of them
        return ($pins->first() ?? 0) >= 2 && $pins->first() * 2 > $pins->sum() ? (string) $pins->keys()->first() : null;
    }

    private function countFor(array $ids, ?string $gender): int
    {
        if (!$gender) {
            return count($ids);
        }
        $pg = $this->index()['pg'];

        return count(array_filter($ids, fn ($id) => in_array($pg[$id]['gender'] ?? null, [$gender, 'unisex'], true)));
    }

    /**
     * The PGs of [id => km|null], with `distance_km` set. With a gender: that gender's PGs first, then co-living ones.
     * Featured PGs come first, then the nearest (or, for a city, the most viewed).
     */
    private function load(array $idKm, ?string $gender, string $order = 'near'): Collection
    {
        if (!$idKm) {
            return collect();
        }
        $q = Property::active()->with(['city', 'locality', 'images'])->whereIn('id', array_keys($idKm));
        if ($gender) {
            $q->whereIn('gender', [$gender, 'unisex']);
        }

        return $q->get()
            ->each(fn ($p) => $p->setAttribute('distance_km', $idKm[$p->id] ?? null))
            ->sortBy(fn ($p) => [
                $p->is_featured ? 0 : 1,
                $gender && $p->gender !== $gender ? 1 : 0,
                $order === 'popular' ? -$p->view_count : ($p->distance_km ?? 0),
            ])->values();
    }

    /* ==================================================================== the index */

    /**
     * Worked out once every few minutes:
     *   pg         [property_id => lat, lng, place, locality_id, city_id, gender]
     *   areas      [area_id => centre, in [property_id => km|null], near [property_id => km]]
     *   loc_area   [locality_id => area_id]  an owner's locality that belongs to one of our areas
     *   area_slugs [area_id => slug]
     */
    private function index(): array
    {
        return $this->index ??= Cache::remember(self::CACHE_KEY . ':' . self::fingerprint(), self::CACHE_SECONDS, fn () => $this->build());
    }

    private function build(): array
    {
        $loc = app(PgLocation::class);
        $props = Property::active()->with(['city', 'locality'])->get();
        $pins = $loc->pinsByLocality();
        $pg = [];
        foreach ($props as $p) {
            [$point, $place] = $loc->locate($p, $pins);
            $pg[$p->id] = [
                'lat' => $point[0] ?? null, 'lng' => $point[1] ?? null, 'place' => $place,
                'locality_id' => $p->locality_id ? (int) $p->locality_id : null, 'city_id' => (int) $p->city_id, 'gender' => $p->gender,
            ];
        }

        $areas = SeoArea::with('city')->where('is_active', true)->get();
        $byCity = $areas->groupBy('city_id');

        // 1. owners' localities named like one of our areas
        $locIds = collect($pg)->pluck('locality_id')->filter()->unique();
        $localities = Locality::with('city')->whereIn('id', $locIds)->get()->keyBy('id');
        $locArea = [];
        foreach ($localities as $l) {
            $a = $this->matchByName($l->name, $l->city?->slug, $byCity[$l->city_id] ?? collect());
            if ($a) {
                $locArea[$l->id] = $a->id;
            }
        }

        // 2. each area's centre: its own, or the middle of the PGs named after it
        $centres = [];
        foreach ($areas as $a) {
            $named = array_keys(array_filter($pg, fn ($r) => ($locArea[$r['locality_id']] ?? null) === $a->id));
            $centres[$a->id] = ($a->latitude && $a->longitude) ? [(float) $a->latitude, (float) $a->longitude] : $this->centreOf($named, $pg);
        }

        // 3. a locality with another name whose PGs all lie in (or just beside) one area
        foreach ($localities as $l) {
            if (isset($locArea[$l->id])) {
                continue;
            }
            $points = array_values(array_filter($pg, fn ($r) => $r['locality_id'] === $l->id && $r['lat'] !== null && $r['place'] !== 'city'));
            if (!$points) {
                continue;
            }
            $best = null;
            foreach ($byCity[$l->city_id] ?? [] as $a) {
                if (!$centres[$a->id]) {
                    continue;
                }
                $far = max(array_map(fn ($r) => $this->km($centres[$a->id], [$r['lat'], $r['lng']]), $points));
                if ($far <= $a->radius_km + self::GEO_SLACK_KM && (!$best || $far < $best[1])) {
                    $best = [$a->id, $far];
                }
            }
            if ($best) {
                $locArea[$l->id] = $best[0];
            }
        }

        // 4. the PGs in and near each area
        $out = [];
        foreach ($areas as $a) {
            $centre = $centres[$a->id];
            $in = [];
            $near = [];
            foreach ($pg as $id => $r) {
                $km = ($centre && $r['lat'] !== null && $r['place'] !== 'city') ? $this->km($centre, [$r['lat'], $r['lng']]) : null;
                // a PG whose locality is one of our areas is in that area only, so two areas side by side
                // (Sector 125 and 126) don't show the same PGs; the others are placed by the map
                $named = $locArea[$r['locality_id']] ?? null;
                if ($named === $a->id || ($named === null && $km !== null && $km <= $a->radius_km)) {
                    $in[$id] = $km === null ? null : round($km, 1);
                } elseif ($km !== null && $km <= self::NEAR_KM) {
                    $near[$id] = round($km, 1);
                }
            }
            asort($near);
            $out[$a->id] = ['centre' => $centre, 'in' => $in, 'near' => $near];
        }

        return ['pg' => $pg, 'areas' => $out, 'loc_area' => $locArea, 'area_slugs' => $areas->pluck('slug', 'id')->all()];
    }

    private function centreOf(array $ids, array $pg): ?array
    {
        $points = array_filter(array_map(fn ($id) => $pg[$id] ?? null, $ids), fn ($r) => $r && $r['lat'] !== null && $r['place'] !== 'city');
        if (!$points) {
            return null;
        }

        return [array_sum(array_column($points, 'lat')) / count($points), array_sum(array_column($points, 'lng')) / count($points)];
    }

    /** The area an owner-typed locality name means, if it clearly means one. */
    public function matchByName(string $name, ?string $citySlug, Collection $areas): ?SeoArea
    {
        $n = $this->norm($name);
        if ($n === '' || $areas->isEmpty()) {
            return null;
        }
        $names = $areas->mapWithKeys(fn (SeoArea $a) => [$a->id => array_values(array_unique(array_filter(
            array_map(fn ($x) => $this->norm((string) $x), array_merge([$a->name], $a->aliases ?? []))
        )))]);

        foreach ($areas as $a) {
            if (in_array($n, $names[$a->id], true)) {
                return $a;
            }
        }
        // "noida sec 37", "sector-22-a": the sector number (Greater Noida has its own sector numbers)
        $otherSectors = $citySlug === 'noida' && preg_match('/\bgreater noida\b|\bnoida extension\b/', $n);
        if (!$otherSectors && preg_match('/\bsector (\d{1,3})\b/', $n, $m)) {
            $a = $areas->first(fn (SeoArea $a) => $a->slug === 'sector-' . (int) $m[1]);
            if ($a) {
                return $a;
            }
        }
        // the area's name inside a longer one ("saptarishi appt sector 23 rohini"): small areas before wide ones
        $ordered = $areas->sortBy(fn (SeoArea $a) => [$a->radius_km, -strlen($a->name)]);
        foreach ($ordered as $a) {
            foreach ($names[$a->id] as $x) {
                if (strlen($x) >= 4 && !str_starts_with($x, 'sector ') && preg_match('/\b' . preg_quote($x, '/') . '\b/', $n)) {
                    return $a;
                }
            }
        }

        return null;
    }

    private function norm(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
        $s = preg_replace(['/(\d)([a-z])/', '/([a-z])(\d)/'], '$1 $2', $s);
        $s = preg_replace('/\b(sec|sect|sectr|sectore|sector)\b/', 'sector', $s);
        $s = trim(preg_replace('/\s+/', ' ', $s));
        $cities = 'new delhi|delhi|noida|gurgaon|gurugram|ghaziabad|gzb|faridabad|haryana|uttar pradesh|up|ncr|india';
        for ($i = 0; $i < 2; $i++) {
            $s = preg_replace('/^(?:new delhi|delhi|noida|gurgaon|gurugram|ghaziabad|faridabad)\s+(?=\S)/', '', $s);
            $s = preg_replace('/(?<!greater)\s+(?:' . $cities . ')$/', '', $s);
        }

        return trim($s);
    }

    private function km(array $a, array $b): float
    {
        return app(PgLocation::class)->km($a[0], $a[1], $b[0], $b[1]);
    }
}
