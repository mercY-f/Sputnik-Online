<?php

namespace App\Http\Controllers;

use App\Models\Satellite;
use App\Support\SatelliteCache;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SatelliteController extends Controller
{
    /**
     * Main categories rendered as dedicated chips on the frontend.
     * Everything else is aggregated into the OTHER chip.
     */
    private const MAIN_CATEGORIES = ['ISS', 'STARLINK', 'ONEWEB', 'NAVIGATION', 'TELESCOPE'];

    /**
     * Show the globe tracker page with initial data
     */
    public function index(Request $request)
    {
        $count = Satellite::count();

        // Загружаем профиль и роль, если пользователь авторизован
        if ($request->user()) {
            $request->user()->load(['role', 'profile']);
        }

        $categories = $this->getCategoriesData();
        $maxUpdatedAt = Satellite::max('updated_at');

        return Inertia::render('Globe/Index', [
            'satelliteCount' => $count,
            'categories' => $categories,
            'tleStatus' => [
                'epoch' => null,
                'updatedAt' => $maxUpdatedAt ? Carbon::parse($maxUpdatedAt)->toISOString() : null,
            ],
        ]);
    }

    /**
     * API endpoint: Return satellite data grouped by category (JSON)
     */
    public function api(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        // Free-text search bypasses the category cache: results are not cached
        // to avoid polluting category keys with arbitrary query strings.
        if ($search !== '') {
            $query = Satellite::select(
                'id',
                'name',
                'catalog_number',
                'tle1',
                'tle2',
                'category',
                'country',
                'country_name',
                'launch_date',
                'launch_site',
                'purpose',
                'object_type',
                'decay_date',
                'rcs_size'
            );

            $driver = $query->getConnection()->getDriverName();
            $op = $driver === 'pgsql' ? 'ilike' : 'like';
            $pattern = '%' . $search . '%';

            $satellites = $query
                ->where(function ($q) use ($op, $pattern) {
                    $q->where('name', $op, $pattern)
                        ->orWhere('catalog_number', $op, $pattern);
                })
                ->orderBy('name')
                ->limit(25)
                ->get();

            return response()->json($satellites);
        }

        $category = SatelliteCache::normalizeCategory($request->query('category', 'ALL'));

        $satellites = Cache::remember(SatelliteCache::apiKey($category), 3600, function () use ($category) {
            $query = Satellite::select(
                'id',
                'name',
                'catalog_number',
                'tle1',
                'tle2',
                'category',
                'country',
                'country_name',
                'launch_date',
                'launch_site',
                'purpose',
                'object_type',
                'decay_date',
                'rcs_size'
            )->orderBy('id');

            if ($category === 'OTHER') {
                // OTHER chip aggregates every category without a dedicated chip
                $query->where(function ($q) {
                    $q->whereNotIn('category', self::MAIN_CATEGORIES)
                        ->orWhereNull('category');
                });
            } elseif ($category !== 'ALL') {
                $query->where('category', $category);
            }

            return $query->get();
        });

        return response()->json($satellites);
    }

    /**
     * Return available satellite categories with counts
     */
    public function categories()
    {
        return response()->json($this->getCategoriesData());
    }

    /**
     * Get cached category counts including total 'ALL' count.
     */
    protected function getCategoriesData(): array
    {
        return Cache::remember(SatelliteCache::categoriesKey(), 3600, function () {
            $categories = Satellite::selectRaw('category, COUNT(*) as count')
                ->groupBy('category')
                ->orderBy('count', 'desc')
                ->pluck('count', 'category');

            $allCount = Satellite::count();

            return [
                'ALL' => $allCount,
                ...$categories->toArray(),
            ];
        });
    }
}
