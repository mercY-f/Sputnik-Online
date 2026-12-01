<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Satellite;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

class SatelliteAPIController extends Controller
{
    /**
     * Get the authenticated user's favorite satellites (N:M relationship)
     */
    public function getFavorites(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        // Fetch user with favorite satellites (BelongsToMany)
        $userWithFavorites = $user->load('favoriteSatellites');

        return response()->json([
            'favorites' => $userWithFavorites->favoriteSatellites
        ]);
    }

    /**
     * Toggle a satellite in the user's favorites
     */
    public function toggleFavorite(Request $request, $satelliteId)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if (!ctype_digit((string) $satelliteId) || !Satellite::whereKey((int) $satelliteId)->exists()) {
            return response()->json(['error' => 'Satellite not found'], 404);
        }

        // N:M Pivot table sync without detaching
        $user->favoriteSatellites()->toggle($satelliteId);

        return response()->json(['success' => true]);
    }
}
