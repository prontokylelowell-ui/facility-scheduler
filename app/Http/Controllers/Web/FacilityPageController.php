<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\FoodPackage;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Blade CRUD for the Facilities entity (core entity #1).
 */
class FacilityPageController extends Controller
{
    public function index(Request $request)
    {
        $query = Facility::with(['facilityType', 'foodOptions']);

        if ($request->filled('search')) {
            $query->where('name', 'ilike', '%'.$request->search.'%');
        }

        if ($request->filled('facility_type_id')) {
            $query->where('facility_type_id', $request->facility_type_id);
        }

        $mealFrom = FoodPackage::where('is_active', true)->min('price_per_head');

        return view('facilities.index', [
            'facilities' => $query->orderBy('name')->paginate(9)->withQueryString(),
            'facilityTypes' => FacilityType::orderBy('name')->get(),
            'bookable' => $this->bookableFacilityIds(),
            'mealFrom' => $mealFrom !== null ? (float) $mealFrom : null,
        ]);
    }

    /**
     * Facility detail page: gallery, amenities, on-site meals, operating hours,
     * a month availability calendar and the booking call-to-action.
     */
    public function show(Request $request, Facility $facility)
    {
        $facility->load(['facilityType', 'foodOptions', 'operatingHours', 'blackoutDates']);

        // Month being viewed (never trust the query string).
        $month = now()->startOfMonth();
        if ($request->filled('month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->month)) {
            try {
                $month = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            } catch (\Throwable $e) {
                $month = now()->startOfMonth();
            }
        }

        $availability = $this->monthAvailability($facility, $month);

        return view('facilities.show', [
            'facility' => $facility,
            'calendar' => $this->buildCalendar($month, $availability),
            'month' => $month,
            'prevMonth' => (clone $month)->subMonthNoOverflow(),
            'nextMonth' => (clone $month)->addMonthNoOverflow(),
            'bookableNow' => $this->bookableFacilityIds()->has($facility->id),
            'foodPackages' => FoodPackage::where('is_active', true)->orderBy('price_per_head')->get(),
            'activities' => Activity::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Facility IDs that the booking engine says are free right now.
     * Uses is_facility_available(), which is SECURITY DEFINER and therefore
     * sees every booking regardless of the caller's RLS policy.
     */
    private function bookableFacilityIds(): Collection
    {
        $rows = DB::select("
            SELECT f.id,
                   is_facility_available(
                       (f.id)::integer,
                       now(),
                       LEAST(now() + interval '15 minutes',
                             date_trunc('day', now()) + interval '1 day' - interval '1 second'),
                       NULL::integer
                   ) AS bookable
            FROM facilities f
        ");

        return collect($rows)
            ->filter(fn ($r) => $r->bookable === true || $r->bookable === 't')
            ->pluck('id')
            ->flip();
    }

    /**
     * day (Y-m-d) => true when the facility is free for its whole open window.
     * One query for the whole month, again relying on the SECURITY DEFINER
     * availability function so the result is not filtered by RLS.
     */
    private function monthAvailability(Facility $facility, Carbon $month): array
    {
        $rows = DB::select('
            SELECT d::date AS day,
                   is_facility_available(
                       ?::integer,
                       (d::date + oh.open_time)::timestamptz,
                       (d::date + oh.close_time)::timestamptz,
                       NULL::integer
                   ) AS free
            FROM generate_series(?::date, ?::date, interval \'1 day\') AS d
            JOIN operating_hours oh
              ON oh.facility_id = ?
             AND oh.day_of_week = EXTRACT(ISODOW FROM d)::integer
        ', [
            $facility->id,
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
            $facility->id,
        ]);

        $map = [];
        foreach ($rows as $row) {
            $key = Carbon::parse($row->day)->toDateString();
            $map[$key] = ($row->free === true || $row->free === 't');
        }

        return $map;
    }

    /**
     * Build a Monday-first month grid: weeks of cells, each cell either null
     * (padding) or ['date' => Carbon, 'state' => 'free'|'busy'|'closed'].
     */
    private function buildCalendar(Carbon $month, array $availability): array
    {
        $cursor = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $today = now()->toDateString();

        $weeks = [];
        $week = [];

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();

            if ($cursor->month !== $month->month) {
                $week[] = null;
            } else {
                $state = ! array_key_exists($key, $availability)
                    ? 'closed'
                    : ($availability[$key] ? 'free' : 'busy');

                $week[] = [
                    'day' => $cursor->day,
                    'date' => $key,
                    'state' => $state,
                    'today' => $key === $today,
                ];
            }

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }

            $cursor->addDay();
        }

        return $weeks;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:facilities,name',
            'facility_type_id' => 'required|integer|exists:facility_types,id',
            'location' => 'required|string|max:200',
            'address' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:500',
            'image' => 'nullable|string|max:255',
            'capacity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $validated['is_active'] = true;

        Facility::create($validated);

        return redirect()->route('facilities.index')
            ->with('success', 'Facility "'.$validated['name'].'" created.');
    }

    public function update(Request $request, Facility $facility)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:facilities,name,'.$facility->id,
            'facility_type_id' => 'required|integer|exists:facility_types,id',
            'location' => 'required|string|max:200',
            'address' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:500',
            'image' => 'nullable|string|max:255',
            'capacity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $facility->update($validated);

        return redirect()->route('facilities.index')
            ->with('success', 'Facility "'.$facility->name.'" updated.');
    }

    public function destroy(Facility $facility)
    {
        try {
            $name = $facility->name;
            $facility->delete();
        } catch (QueryException $e) {
            return redirect()->route('facilities.index')
                ->with('error', 'Cannot delete "'.$facility->name.'": related bookings still reference it (FK ON DELETE RESTRICT).');
        }

        return redirect()->route('facilities.index')
            ->with('success', 'Facility "'.$name.'" deleted.');
    }
}
