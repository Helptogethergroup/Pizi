<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The areas with their own local SEO page (/pg-in-delhi/laxmi-nagar, /boys-pg-in-delhi/laxmi-nagar, ...).
 * They are chosen, not typed by owners, so each place has one clean page. Owners' own localities stay as they are.
 * The first list comes from database/data/seo_areas.php; an area already there is never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seo_areas')) {
            Schema::create('seo_areas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('city_id')->constrained()->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('slug', 140);
                $table->string('pincode', 10)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('radius_km', 4, 1)->default(1.0);
                $table->json('aliases')->nullable();
                $table->text('intro')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['city_id', 'slug']);
            });
        }

        $cities = DB::table('cities')->pluck('id', 'slug');
        $now = now();
        foreach (require database_path('data/seo_areas.php') as $citySlug => $rows) {
            $cityId = $cities[$citySlug] ?? null;
            if (!$cityId) {
                continue;
            }
            foreach ($rows as [$name, $pin, $lat, $lng, $radius, $aliases]) {
                $slug = Str::slug($name);
                if (DB::table('seo_areas')->where('city_id', $cityId)->where('slug', $slug)->exists()) {
                    continue;
                }
                DB::table('seo_areas')->insert([
                    'city_id' => $cityId, 'name' => $name, 'slug' => $slug, 'pincode' => $pin,
                    'latitude' => $lat, 'longitude' => $lng, 'radius_km' => $radius,
                    'aliases' => $aliases ? json_encode(array_values($aliases)) : null,
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_areas');
    }
};
