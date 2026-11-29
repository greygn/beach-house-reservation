<?php

namespace App\Http\Controllers\Web;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\House;
use App\Models\HouseType;
use App\Models\Service;
use App\Models\Status;
use App\Models\User;
use App\Services\ReservationService;
use App\Services\CalendarService;
use App\Services\ReviewService;
use App\Services\StaffService;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservations,
        private readonly ReviewService $reviews,
        private readonly StaffService $staffService,
        private readonly StatsService $stats,
        private readonly CalendarService $calendar,
    ) {
    }

    public function bookings(Request $request): View
    {
        $filters = $request->validate([
            'house_id' => 'nullable|integer',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
        ]);

        $bookings = $this->reservations->adminQuery($filters)
            ->orderByDesc('time_start')
            ->paginate(30)
            ->withQueryString();

        $staff = $this->staffService->withAvailabilityData();
        $plans = $bookings->getCollection()
            ->filter(fn ($b) => $b->status === BookingStatus::Pending && $b->time_end->isFuture() && $b->services->isNotEmpty())
            ->mapWithKeys(fn ($b) => [$b->id => $this->staffService->approvalPlan($b, $staff)]);

        return view('admin.bookings', [
            'bookings' => $bookings,
            'houses' => House::orderBy('name')->get(),
            'plans' => $plans,
            'filters' => $filters,
            'statuses' => BookingStatus::cases(),
        ]);
    }

    public function stats(Request $request): View
    {
        $period = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        return view('admin.stats', [
            'stats' => $this->stats->overview($period['date_from'] ?? null, $period['date_to'] ?? null),
            'period' => $period,
        ]);
    }

    public function calendar(Request $request): View
    {
        $params = $request->validate([
            'week' => 'nullable|date',
            'house_id' => 'nullable|integer',
        ]);

        return view('admin.calendar', [
            'week' => $this->calendar->week(Carbon::parse($params['week'] ?? 'today'), $params['house_id'] ?? null),
            'houses' => House::orderBy('name')->get(),
            'houseId' => $params['house_id'] ?? null,
        ]);
    }

    public function reviews(Request $request): View
    {
        return view('admin.reviews', [
            'reviews' => $this->reviews->adminQuery($request->query('status_id'))
                ->paginate(30)
                ->withQueryString(),
            'statuses' => Status::orderBy('id')->get(),
            'statusId' => $request->query('status_id'),
        ]);
    }

    public function houses(): View
    {
        return view('admin.houses', [
            'houses' => House::orderBy('name')->get(),
            'types' => HouseType::orderBy('name')->get(),
        ]);
    }

    public function houseTypes(): View
    {
        return view('admin.house-types', ['types' => HouseType::orderBy('name')->get()]);
    }

    public function addons(): View
    {
        return view('admin.addons', ['addons' => Addon::orderBy('addon_name')->get()]);
    }

    public function services(): View
    {
        return view('admin.services', ['services' => Service::orderBy('name')->get()]);
    }

    public function staff(): View
    {
        return view('admin.staff', [
            'staff' => User::where('is_staff', true)->with(['shifts' => fn ($q) => $q->where('time_end', '>', now())->orderBy('time_start')])->orderBy('name')->get(),
        ]);
    }

    public function users(): View
    {
        return view('admin.users', ['users' => User::orderBy('id')->paginate(30)]);
    }
}
