<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\House;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews)
    {
    }

    // GET /houses/{house}/reviews (published only)
    public function indexByHouse(House $house): JsonResponse
    {
        return response()->json($this->reviews->publishedForHouse($house)->paginate());
    }

    // GET /admin/reviews?status_id=
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->reviews->adminQuery($request->query('status_id'))->paginate());
    }

    // POST /bookings/{booking}/review
    public function store(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $this->reviews->assertReviewable($booking);

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'text' => 'nullable|string|max:5000',
        ]);

        return response()->json($this->reviews->create($booking, $data), 201);
    }

    // PATCH /admin/reviews/{review}/status
    public function updateStatus(Request $request, Review $review): JsonResponse
    {
        $data = $request->validate([
            'status_id' => 'required|exists:statuses,id',
        ]);

        return response()->json($this->reviews->updateStatus($review, $data['status_id']));
    }
}
