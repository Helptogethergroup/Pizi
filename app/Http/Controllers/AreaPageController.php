<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Locality;
use App\Models\SeoArea;
use App\Services\AreaPages;

/**
 * Local SEO pages (see App\Services\AreaPages):
 *   /pg-in-{city}/{area}         PG in Laxmi Nagar, Delhi (an owner's locality is sent on to its area)
 *   /boys-pg-in-{city}/{area}    Boys PG in Laxmi Nagar, Delhi
 *   /girls-pg-in-{city}/{area}   Girls PG in Laxmi Nagar, Delhi
 *   /boys-pg-in-{city}           Boys PG in Delhi
 *   /girls-pg-in-{city}          Girls PG in Delhi
 *   /pg-locations                every area page, by city
 */
class AreaPageController extends Controller
{
    public function __construct(private AreaPages $pages)
    {
    }

    public function show(string $city, string $slug)
    {
        $cityModel = City::where('slug', $city)->firstOrFail();
        if ($area = $this->area($cityModel, $slug)) {
            return $this->render($this->pages->areaPage($area));
        }

        $locality = Locality::with('city')->where('city_id', $cityModel->id)->where('slug', $slug)
            ->where('is_active', true)->firstOrFail();
        if ($to = $this->pages->areaForLocality($locality)) {
            return redirect()->to($this->pages->url($to->city->slug, $to->slug), 301);
        }

        return $this->render($this->pages->localityPage($locality));
    }

    public function boys(string $city, string $slug)
    {
        return $this->genderArea('male', $city, $slug);
    }

    public function girls(string $city, string $slug)
    {
        return $this->genderArea('female', $city, $slug);
    }

    public function cityBoys(string $city)
    {
        return $this->genderCity('male', $city);
    }

    public function cityGirls(string $city)
    {
        return $this->genderCity('female', $city);
    }

    public function index()
    {
        $groups = $this->pages->allIndexable();
        $cities = City::whereIn('id', $groups->keys())->orderBy('display_order')->orderBy('name')->get();

        return view('public.areas-index', compact('groups', 'cities'));
    }

    private function genderArea(string $gender, string $city, string $slug)
    {
        $cityModel = City::where('slug', $city)->firstOrFail();
        if ($area = $this->area($cityModel, $slug)) {
            return $this->render($this->pages->areaPage($area, $gender));
        }

        // an owner's locality: the Boys / Girls page of its area, or else the locality's own page
        $locality = Locality::with('city')->where('city_id', $cityModel->id)->where('slug', $slug)
            ->where('is_active', true)->firstOrFail();
        $to = $this->pages->areaForLocality($locality);

        return redirect()->to($to
            ? $this->pages->url($to->city->slug, $to->slug, $gender)
            : $this->pages->url($cityModel->slug, $locality->slug), 301);
    }

    private function genderCity(string $gender, string $city)
    {
        $cityModel = City::where('slug', $city)->where('is_active', true)->firstOrFail();

        return $this->render($this->pages->cityGenderPage($cityModel, $gender));
    }

    private function area(City $city, string $slug): ?SeoArea
    {
        return SeoArea::with('city')->where('city_id', $city->id)->where('slug', $slug)->where('is_active', true)->first();
    }

    private function render(array $v)
    {
        return view('public.area', ['v' => $v]);
    }
}
