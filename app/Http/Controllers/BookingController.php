<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private readonly ReservationService $reservations)
    {
    }

    // GET /bookings (own)
    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['house', 'addons', 'services.service', 'review'])
            ->latest('time_start')
            ->paginate();

        return response()->json($bookings);
    }

    // GET /admin/bookings?house_id=&date_from=&date_to=
    public function adminIndex(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'house_id' => 'sometimes|integer',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date|after_or_equal:date_from',
            'status' => ['sometimes', Rule::enum(BookingStatus::class)],
        ]);

        return response()->json($this->reservations->adminQuery($filters)->orderBy('time_start')->paginate());
    }

    // GET /bookings/{booking}
    public function show(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id || $request->user()->is_admin, 403);

        return response()->json($booking->load(['house', 'addons', 'services.service', 'review']));
    }

    // POST /bookings
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'house_id' => ['required', Rule::exists('houses', 'id')->whereNull('deleted_at')],
            'time_start' => 'required|date|after:now',
            'time_end' => 'required|date|after:time_start',
            'guests' => 'required|integer|min:1',
            'services' => 'sometimes|array',
            'services.*.service_id' => ['required', Rule::exists('services', 'id')->whereNull('deleted_at')],
            'addons' => 'sometimes|array',
            'addons.*.addon_id' => ['required', 'distinct', Rule::exists('addons', 'id')->whereNull('deleted_at')],
            'addons.*.quantity' => 'sometimes|integer|min:1',
        ]);

        return response()->json($this->reservations->create($request->user(), $data), 201);
    }

    // PATCH /admin/bookings/{booking}/approve: assignments = [booking_service_id => staff user_id]
    public function approve(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'assignments' => 'sometimes|array',
            'assignments.*' => ['required', Rule::exists('users', 'id')->where('is_staff', true)],
        ]);

        return response()->json($this->reservations->approve($booking, $data['assignments'] ?? []));
    }

    // POST /bookings/{booking}/pay: 
    public function pay(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $this->reservations->assertPayable($booking);

        $request->validate([
            'card_number' => ['required', 'regex:/^\d{4}( ?\d{4}){3}$/'],
            'card_holder' => 'required|string|max:100',
            'expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
            'cvc' => ['required', 'regex:/^\d{3}$/'],
        ]);

        return response()->json($this->reservations->pay($booking));
    }

    // PATCH /bookings/{booking}/cancel (owner) and /admin/bookings/{booking}/cancel (admin).
    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id || $request->user()->is_admin, 403);

        return response()->json($this->reservations->cancel($booking));
    }
}
