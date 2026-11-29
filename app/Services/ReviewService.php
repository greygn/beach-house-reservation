<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\House;
use App\Models\Review;
use App\Models\Status;
use Illuminate\Database\Eloquent\Builder;

class ReviewService
{
    public function publishedForHouse(House $house): Builder
    {
        return Review::whereHas('booking', fn ($q) => $q->where('house_id', $house->id))
            ->published()
            ->with('booking.user:id,name')
            ->latest('review_date');
    }

    public function adminQuery(int|string|null $statusId): Builder
    {
        return Review::with(['status', 'booking.user', 'booking.house'])
            ->when($statusId, fn ($q, $id) => $q->where('status_id', $id))
            ->latest('review_date');
    }

    public function create(Booking $booking, array $data): Review
    {
        $this->assertReviewable($booking);

        $review = $booking->review()->create($data + [
            'status_id' => Status::where('name', Status::PENDING)->firstOrFail()->id,
            'review_date' => now(),
        ]);

        return $review->load('status');
    }

    public function assertReviewable(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::Active) {
            throw new BusinessRuleException('Отзыв можно оставить только на подтверждённую бронь.', 422);
        }

        if ($booking->time_end->isFuture()) {
            throw new BusinessRuleException('Отзыв можно оставить только после окончания брони.', 422);
        }

        if ($booking->review()->exists()) {
            throw new BusinessRuleException('На эту бронь уже есть отзыв.', 422);
        }
    }

    public function updateStatus(Review $review, int $statusId): Review
    {
        $review->update(['status_id' => $statusId]);

        return $review->load('status');
    }
}
