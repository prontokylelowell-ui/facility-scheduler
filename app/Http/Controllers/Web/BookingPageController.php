<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmation;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Facilitator;
use App\Models\Facility;
use App\Models\FoodPackage;
use App\Models\PaymentMethod;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Blade CRUD for the Bookings entity (core entity #2).
 *
 * RLS note: because SetAppUserIdForRls has run, a plain Booking::all() here
 * would already be filtered by the PostgreSQL policy for app_user. We still
 * scope explicitly so the UI is correct even when connecting as a
 * non-RLS-enforced role (e.g. app_admin).
 */
class BookingPageController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $query = Booking::with([
            'facility.facilityType', 'facility.foodOptions', 'user', 'statusLogs',
            'facilitator', 'foodPackage', 'paymentMethod', 'activities', 'foodOptions',
        ]);

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status') && in_array($request->status, Booking::validStatuses(), true)) {
            $query->where('status', $request->status);
        }

        // Status counters for the dashboard cards (admins see the whole camp,
        // guests see only their own requests).
        $scope = Booking::query();
        if (! $isAdmin) {
            $scope->where('user_id', $user->id);
        }

        $counts = [
            'total' => (clone $scope)->count(),
            'pending' => (clone $scope)->where('status', Booking::STATUS_PENDING)->count(),
            'approved' => (clone $scope)->where('status', Booking::STATUS_APPROVED)->count(),
            'rejected' => (clone $scope)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => (clone $scope)->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        // The next confirmed/pending visit, highlighted at the top of the page.
        $upcoming = (clone $scope)
            ->with(['facility.facilityType', 'foodPackage'])
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->where('end_time', '>=', now())
            ->orderBy('start_time')
            ->first();

        $pendingQueue = $isAdmin
            ? Booking::with(['facility', 'user'])
                ->where('status', Booking::STATUS_PENDING)
                ->orderBy('start_time')
                ->take(5)
                ->get()
            : collect();

        $facilities = Facility::with('foodOptions')->where('is_active', true)->orderBy('name')->get();

        return view('bookings.index', [
            'bookings' => $query->orderByDesc('start_time')->paginate(10)->withQueryString(),
            'facilities' => $facilities,
            'facilityFoodOptions' => $facilities->mapWithKeys(function (Facility $facility) {
                return [$facility->id => $facility->foodOptions->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'name' => $option->name,
                        'description' => $option->description,
                        'price' => (float) $option->price,
                    ];
                })->values()->all()];
            }),
            'facilitators' => Facilitator::where('is_active', true)->orderBy('name')->get(),
            'foodPackages' => FoodPackage::where('is_active', true)->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::where('is_active', true)->orderBy('name')->get(),
            'activities' => Activity::where('is_active', true)->orderBy('name')->get(),
            'selectedFacilityId' => $request->integer('facility') ?: null,
            'isAdmin' => $isAdmin,
            'counts' => $counts,
            'upcoming' => $upcoming,
            'pendingQueue' => $pendingQueue,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'facility_id' => 'required|integer|exists:facilities,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'purpose' => 'required|string|max:255',
            'guest_count' => 'required|integer|min:1',
            'pwd_count' => 'nullable|integer|min:0',
            'children_count' => 'nullable|integer|min:0',
            'senior_count' => 'nullable|integer|min:0',
            'allergies' => 'nullable|string|max:1000',
            'facilitator_id' => 'nullable|integer|exists:facilitators,id',
            'food_package_id' => 'nullable|integer|exists:food_packages,id',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'activities' => 'nullable|array',
            'activities.*' => 'integer|exists:activities,id',
            'food_options' => 'nullable|array',
            'food_options.*' => 'integer|exists:food_options,id',
        ]);

        $breakdown = ($validated['pwd_count'] ?? 0)
            + ($validated['children_count'] ?? 0)
            + ($validated['senior_count'] ?? 0);

        if ($breakdown > $validated['guest_count']) {
            return back()
                ->withErrors(['guest_count' => 'The guest breakdown cannot be more than the total number of guests.'])
                ->withInput();
        }

        $facility = Facility::findOrFail($validated['facility_id']);

        if ($validated['guest_count'] > $facility->capacity) {
            return back()
                ->withErrors(['guest_count' => 'This facility can accommodate at most '.$facility->capacity.' guests.'])
                ->withInput();
        }

        if (! $facility->isAvailable($validated['start_time'], $validated['end_time'])) {
            return back()
                ->withErrors(['facility_id' => 'That slot is already taken or falls on a blackout date.'])
                ->withInput();
        }

        try {
            $booking = DB::transaction(function () use ($validated) {
                $booking = Booking::create([
                    'user_id' => Auth::id(),
                    'facility_id' => $validated['facility_id'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'purpose' => $validated['purpose'],
                    'guest_count' => $validated['guest_count'],
                    'pwd_count' => $validated['pwd_count'] ?? 0,
                    'children_count' => $validated['children_count'] ?? 0,
                    'senior_count' => $validated['senior_count'] ?? 0,
                    'allergies' => $validated['allergies'] ?? null,
                    'facilitator_id' => $validated['facilitator_id'] ?? null,
                    'food_package_id' => $validated['food_package_id'] ?? null,
                    'payment_method_id' => $validated['payment_method_id'] ?? null,
                    'status' => Booking::STATUS_PENDING,
                ]);

                if (! empty($validated['activities'])) {
                    $booking->activities()->sync($validated['activities']);
                }

                if (! empty($validated['food_options'])) {
                    $booking->foodOptions()->sync($validated['food_options']);
                }

                return $booking;
            });
        } catch (QueryException $e) {
            // Postgres exclusion constraint (no_overlap) — the DB-level safety net.
            return back()
                ->withErrors(['facility_id' => 'The database rejected this booking: the slot overlaps an existing pending/approved booking.'])
                ->withInput();
        }

        // Confirmation email — best-effort: a mail transport hiccup must never
        // discard a booking that has already been committed.
        try {
            Mail::to(Auth::user()->email)->send(new BookingConfirmation($booking->load([
                'facility.facilityType', 'facilitator', 'foodPackage', 'paymentMethod', 'activities', 'foodOptions',
            ])));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('bookings.index')
            ->with('popup', 'Your booking request for "'.$facility->name.'" has been sent, and a confirmation email is on its way to '.Auth::user()->email.'. It is now pending admin approval — you can track it in your booking history below.');
    }

    public function cancel(Booking $booking)
    {
        if (! Auth::user()->isAdmin() && $booking->user_id !== Auth::id()) {
            abort(403, 'You can only cancel your own bookings.');
        }

        if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED], true)) {
            return back()->with('error', 'Only pending or approved bookings can be cancelled.');
        }

        $booking->cancel();

        return redirect()->route('bookings.index')->with('success', 'Booking cancelled.');
    }

    public function approve(Request $request, Booking $booking)
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->with('error', 'Only pending bookings can be approved.');
        }

        $request->validate(['remarks' => 'nullable|string|max:255']);

        try {
            $booking->approve($request->remarks);
        } catch (QueryException $e) {
            return back()->with('error', 'Approval failed: an approved booking already occupies that slot.');
        }

        return redirect()->route('bookings.index')->with('success', 'Booking approved.');
    }

    public function reject(Request $request, Booking $booking)
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->with('error', 'Only pending bookings can be rejected.');
        }

        $validated = $request->validate(['remarks' => 'required|string|max:255']);

        $booking->reject($validated['remarks']);

        return redirect()->route('bookings.index')->with('success', 'Booking rejected.');
    }
}
