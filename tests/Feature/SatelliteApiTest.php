<?php

namespace Tests\Feature;

use App\Models\Satellite;
use App\Models\User;
use App\Support\SatelliteCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SatelliteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SatelliteCache::forgetCatalog();
        Cache::flush();
    }

    public function test_api_returns_all_satellites_without_limit_ordered_by_id(): void
    {
        $sat1 = Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);
        $sat2 = Satellite::create([
            'name' => 'STARLINK-1001',
            'catalog_number' => '44713',
            'category' => 'STARLINK',
            'tle1' => '1 44713U 19074A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 44713  53.0540 100.0000 0001000   0.0000   0.0000 15.00000000    11',
        ]);
        $sat3 = Satellite::create([
            'name' => 'NOAA 19',
            'catalog_number' => '33591',
            'category' => 'WEATHER',
            'tle1' => '1 33591U 09005A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 33591  99.0000 100.0000 0001000   0.0000   0.0000 14.00000000    11',
        ]);

        $response = $this->getJson('/api/satellites');

        $response->assertOk();
        $response->assertJsonCount(3);

        $data = $response->json();
        $returnedIds = array_column($data, 'id');
        $this->assertSame([$sat1->id, $sat2->id, $sat3->id], $returnedIds);
    }

    public function test_api_category_filter_returns_only_matching_category(): void
    {
        Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);
        $starlink = Satellite::create([
            'name' => 'STARLINK-1001',
            'catalog_number' => '44713',
            'category' => 'STARLINK',
            'tle1' => '1 44713U 19074A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 44713  53.0540 100.0000 0001000   0.0000   0.0000 15.00000000    11',
        ]);

        $response = $this->getJson('/api/satellites?category=STARLINK');

        $response->assertOk();
        $response->assertJsonCount(1);
        $this->assertSame($starlink->id, $response->json('0.id'));
        $this->assertSame('STARLINK', $response->json('0.category'));
    }

    public function test_api_known_category_case_insensitivity(): void
    {
        Satellite::create([
            'name' => 'NOAA 19',
            'catalog_number' => '33591',
            'category' => 'WEATHER',
            'tle1' => '1 33591U 09005A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 33591  99.0000 100.0000 0001000   0.0000   0.0000 14.00000000    11',
        ]);

        $response = $this->getJson('/api/satellites?category=weather');

        $response->assertOk();
        $response->assertJsonCount(1);
        $this->assertSame('WEATHER', $response->json('0.category'));
        $this->assertTrue(Cache::has(SatelliteCache::apiKey('WEATHER')));
    }

    public function test_api_unknown_category_normalizes_to_all(): void
    {
        Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);
        Satellite::create([
            'name' => 'STARLINK-1001',
            'catalog_number' => '44713',
            'category' => 'STARLINK',
            'tle1' => '1 44713U 19074A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 44713  53.0540 100.0000 0001000   0.0000   0.0000 15.00000000    11',
        ]);

        $response = $this->getJson('/api/satellites?category=UNKNOWN_NONEXISTENT_XYZ');

        $response->assertOk();
        $response->assertJsonCount(2);
        $this->assertTrue(Cache::has(SatelliteCache::apiKey('ALL')));
        $this->assertFalse(Cache::has('satellites:api:UNKNOWN_NONEXISTENT_XYZ:v2'));
    }

    public function test_api_other_category_includes_iridium_weather_and_other_and_excludes_main(): void
    {
        $iss = Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);
        $starlink = Satellite::create([
            'name' => 'STARLINK-1001',
            'catalog_number' => '44713',
            'category' => 'STARLINK',
            'tle1' => '1 44713U 19074A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 44713  53.0540 100.0000 0001000   0.0000   0.0000 15.00000000    11',
        ]);
        $iridium = Satellite::create([
            'name' => 'IRIDIUM 106',
            'catalog_number' => '41917',
            'category' => 'IRIDIUM',
            'tle1' => '1 41917U 17003A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 41917  86.3950 100.0000 0002000   0.0000   0.0000 14.30000000    11',
        ]);
        $weather = Satellite::create([
            'name' => 'NOAA 19',
            'catalog_number' => '33591',
            'category' => 'WEATHER',
            'tle1' => '1 33591U 09005A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 33591  99.0000 100.0000 0001000   0.0000   0.0000 14.00000000    11',
        ]);
        $other = Satellite::create([
            'name' => 'COSMOS 2251 DEB',
            'catalog_number' => '34427',
            'category' => 'OTHER',
            'tle1' => '1 34427U 93036CX  23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 34427  74.0000 100.0000 0010000   0.0000   0.0000 14.50000000    11',
        ]);

        $response = $this->getJson('/api/satellites?category=OTHER');

        $response->assertOk();
        $response->assertJsonCount(3);

        $data = $response->json();
        $ids = array_column($data, 'id');
        $categories = array_column($data, 'category');

        sort($ids);
        $expected = [$iridium->id, $weather->id, $other->id];
        sort($expected);

        $this->assertSame($expected, $ids);
        $this->assertContains('IRIDIUM', $categories);
        $this->assertContains('WEATHER', $categories);
        $this->assertContains('OTHER', $categories);
        $this->assertNotContains($iss->id, $ids);
        $this->assertNotContains($starlink->id, $ids);
        $this->assertNotContains('ISS', $categories);
        $this->assertNotContains('STARLINK', $categories);
    }

    public function test_api_search_filters_by_name_or_catalog_number_without_polluting_cache(): void
    {
        $iss = Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);
        Satellite::create([
            'name' => 'STARLINK-1001',
            'catalog_number' => '44713',
            'category' => 'STARLINK',
            'tle1' => '1 44713U 19074A   23320.50000000  .00000000  00000-0  00000-0 0  9999',
            'tle2' => '2 44713  53.0540 100.0000 0001000   0.0000   0.0000 15.00000000    11',
        ]);

        $byName = $this->getJson('/api/satellites?search=iss');

        $byName->assertOk();
        $byName->assertJsonCount(1);
        $this->assertSame($iss->id, $byName->json('0.id'));

        $byCatalog = $this->getJson('/api/satellites?search=25544');

        $byCatalog->assertOk();
        $byCatalog->assertJsonCount(1);
        $this->assertSame($iss->id, $byCatalog->json('0.id'));

        $noMatch = $this->getJson('/api/satellites?search=NONEXISTENT_XYZ');
        $noMatch->assertOk();
        $noMatch->assertJsonCount(0);

        // Search must never write into category cache keys
        $this->assertFalse(Cache::has(SatelliteCache::apiKey('ALL')));
        $this->assertFalse(Cache::has(SatelliteCache::apiKey('ISS')));
        $this->assertFalse(Cache::has(SatelliteCache::apiKey('NONEXISTENT_XYZ')));
    }

    public function test_toggle_favorite_returns_404_for_missing_satellite(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/user/favorites/999999/toggle')
            ->assertStatus(404)
            ->assertJson(['error' => 'Satellite not found']);

        $this->actingAs($user)
            ->postJson('/api/user/favorites/abc/toggle')
            ->assertStatus(404)
            ->assertJson(['error' => 'Satellite not found']);

        $this->assertSame(0, $user->favoriteSatellites()->count());
    }

    public function test_alert_rules_index_does_not_pass_full_satellites_list(): void
    {
        Satellite::create([
            'name' => 'ISS (ZARYA)',
            'catalog_number' => '25544',
            'category' => 'ISS',
            'tle1' => '1 25544U 98067A   26299.20906838  .00006121  00000+0  11890-3 0  9995',
            'tle2' => '2 25544  51.6337  11.7282 0006920 310.9581  49.0809 15.49059765592065',
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/alert-rules');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('AlertRules/Index')
            ->has('rules')
            ->missing('satellites')
        );
    }
}
