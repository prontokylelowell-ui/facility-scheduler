<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = Booking::with([
            'user', 'facility.facilityType', 'statusLogs',
            'facilitator', 'foodPackage', 'paymentMethod', 'activities', 'foodOptions',
        ]);

        if (! Auth::user()->isAdmin()) {
            $query->where('user_id', Auth::id());
        } else {
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }
        }

        if ($request->filled('facility_id')) {
            $query->where('facility_id', $request->facility_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date')) {
            $query->where('start_time', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('start_time', '<=', $request->to_date);
        }

        return response()->json([
            'data' => $query->orderByDesc('start_time')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'facility_id' => 'required|exists:facilities,id',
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
            return response()->json([
                'message' => 'The guest breakdown cannot be more than the total number of guests.',
                'errors' => ['guest_count' => ['Guest breakdown exceeds the total guest count.']],
            ], 422);
        }

        $facility = Facility::findOrFail($validated['facility_id']);

        if ($validated['guest_count'] > $facility->capacity) {
            return response()->json([
                'message' => 'The number of guests exceeds this facility\'s capacity of '.$facility->capacity.'.',
                'errors' => ['guest_count' => ['Guest count exceeds facility capacity.']],
            ], 422);
        }

        $isAvailable = $facility->isAvailable(
            $validated['start_time'],
            $validated['end_time']
        );

        if (! $isAvailable) {
            return response()->json([
                'message' => 'The requested time slot conflicts with an existing pending/approved booking or falls on a blackout date.',
                'errors' => ['facility_id' => ['Facility is not available at the requested time.']],
            ], 422);
        }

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

        return response()->json([
            'message' => 'Booking created successfully. Status: pending.',
            'data' => $booking->load([
                'facility.facilityType', 'facilitator', 'foodPackage', 'paymentMethod', 'activities', 'foodOptions',
            ]),
        ], 201);
    }

    public function show(Booking $booking)
    {
        if (! Auth::user()->isAdmin() && $booking->user_id !== Auth::id()) {
            abort(403, 'Unauthorized to view this booking.');
        }

        return response()->json([
            'data' => $booking->load([
                'user', 'facility.facilityType', 'facility.foodOptions', 'statusLogs.changedBy',
                'facilitator', 'foodPackage', 'paymentMethod', 'activities', 'foodOptions',
            ]),
        ]);
    }

    public function approve(Request $request, Booking $booking)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only admins can approve bookings.');
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'message' => 'Only pending bookings can be approved.',
            ], 422);
        }

        $request->validate([
            'remarks' => 'nullable|string|max:255',
        ]);

        $start = microtime(true);
        try {
            DB::transaction(function () use ($booking, $request) {
                $booking->approve($request->remarks);
            });
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Approval failed. Possible schedule conflict.',
                'error' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Booking approved.',
            'data' => $booking->fresh(),
        ]);
    }

    public function reject(Request $request, Booking $booking)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only admins can reject bookings.');
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return response()->json([
                'message' => 'Only pending bookings can be rejected.',
            ], 422);
        }

        $request->validate([
            'remarks' => 'required|string|max:255',
        ]);

        $booking->reject($request->remarks);

        return response()->json([
            'message' => 'Booking rejected.',
            'data' => $booking->fresh(),
        ]);
    }

    public function cancel(Booking $booking)
    {
        if (! Auth::user()->isAdmin() && $booking->user_id !== Auth::id()) {
            abort(403, 'Unauthorized to cancel this booking.');
        }

        if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])) {
            return response()->json([
                'message' => 'Only pending or approved bookings can be cancelled.',
            ], 422);
        }

        $booking->cancel();

        return response()->json([
            'message' => 'Booking cancelled.',
            'data' => $booking->fresh(),
        ]);
    }
}
