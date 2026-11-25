<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\FoodPackage;
use App\Models\OperatingHour;

/**
 * Public marketing homepage.
 *
 * Reads only the facility catalogue, which has no RLS policy (see migration
 * 000011): everything that is actually bookable stays behind `auth` +
 * `set.rls`. Guests see the hero + facility highlights; every booking action
 * links into the authenticated area (the auth middleware then bounces them
 * through /login and back).
 */
class HomeController extends Controller
{
    public function index()
    {
        $mealFrom = FoodPackage::where('is_active', true)->min('price_per_head');

        return view('home', [
            'featured' => Facility::with(['facilityType', 'foodOptions'])
                ->where('is_active', true)
                ->orderByDesc('capacity')
                ->limit(6)
                ->get(),
            'facilityTypes' => FacilityType::withCount([
                'facilities as active_count' => fn ($q) => $q->where('is_active', true),
            ])->orderBy('name')->get(),
            'activities' => Activity::where('is_active', true)->orderBy('name')->limit(6)->get(),
            'mealFrom' => $mealFrom !== null ? (float) $mealFrom : null,
            'stats' => [
                'facilities' => Facility::where('is_active', true)->count(),
                'activities' => Activity::where('is_active', true)->count(),
                'open_hours' => OperatingHour::count(),
            ],
        ]);
    }
}
