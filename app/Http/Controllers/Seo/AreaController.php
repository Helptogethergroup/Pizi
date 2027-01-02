<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\SeoArea;
use App\Services\AreaPages;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** SEO panel: the areas that have their own local page (PG / Boys PG / Girls PG in an area). */
class AreaController extends Controller
{
    public function index(Request $request, AreaPages $pages)
    {
        $cities = City::whereIn('id', SeoArea::select('city_id'))->orderBy('display_order')->orderBy('name')->get();
        $cityId = (int) $request->query('city', 0);
        $areas = SeoArea::with('city')
            ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
            ->orderBy('city_id')->orderBy('name')->get();
        $stats = $pages->panelStats();

        return view('seo.areas.index', compact('areas', 'cities', 'cityId', 'stats'));
    }

    public function create()
    {
        return view('seo.areas.form', ['area' => new SeoArea(['radius_km' => 1.0, 'is_active' => true]), 'cities' => $this->cities()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['slug'] = Str::slug($data['name']);
        if (SeoArea::where('city_id', $data['city_id'])->where('slug', $data['slug'])->exists()) {
            return back()->withInput()->withErrors(['name' => 'This city already has an area with this name.']);
        }
        $area = SeoArea::create($data);

        return redirect()->route('seo.areas.index', ['city' => $area->city_id])->with('success', "Area page for {$area->name} added.");
    }

    public function edit(SeoArea $area)
    {
        return view('seo.areas.form', ['area' => $area, 'cities' => $this->cities()]);
    }

    public function update(Request $request, SeoArea $area)
    {
        // the web address stays the same when the name is changed, so links and Google keep working
        $area->update($this->validated($request, $area));

        return redirect()->route('seo.areas.index', ['city' => $area->city_id])->with('success', "Area page for {$area->name} saved.");
    }

    private function validated(Request $request, ?SeoArea $area): array
    {
        $data = $request->validate([
            'city_id' => [$area ? 'prohibited' : 'required', Rule::exists('cities', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'pincode' => ['nullable', 'regex:/^\d{6}$/'],
            'latitude' => ['nullable', 'numeric', 'between:6,38', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:68,98', 'required_with:latitude'],
            'radius_km' => ['required', 'numeric', 'between:0.3,10'],
            'aliases' => ['nullable', 'string', 'max:1000'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ], [
            'pincode.regex' => 'A PIN code is 6 digits.',
            'latitude.between' => 'This is not a place in India.',
            'longitude.between' => 'This is not a place in India.',
        ]);
        $data['aliases'] = collect(preg_split('/[,\n]+/', (string) ($data['aliases'] ?? '')))
            ->map(fn ($a) => trim(mb_strtolower($a)))->filter()->unique()->values()->all() ?: null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function cities()
    {
        return City::where('is_active', true)->orderBy('display_order')->orderBy('name')->get();
    }
}
