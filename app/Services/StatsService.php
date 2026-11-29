<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\House;
use App\Models\Review;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StatsService
{
    public function overview(?string $from, ?string $to): array
    {
        $bookings = Booking::query()
            ->when($from, fn ($q, $d) => $q->where('time_start', '>=', Carbon::parse($d)->startOfDay()))
            ->when($to, fn ($q, $d) => $q->where('time_start', '<=', Carbon::parse($d)->endOfDay()))
            ->selectRaw('house_id,
                count(*) as total,
                sum(case when status = ? then 1 else 0 end) as confirmed,
                sum(case when status = ? then 1 else 0 end) as pending,
                sum(case when status = ? then 1 else 0 end) as cancelled,
                sum(case when status = ? then total_price else 0 end) as revenue',
                [BookingStatus::Active->value, BookingStatus::Pending->value, BookingStatus::Cancelled->value, BookingStatus::Active->value])
            ->groupBy('house_id')
            ->get()
            ->keyBy('house_id');

        $ratings = Review::published()
            ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->when($from, fn ($q, $d) => $q->where('bookings.time_start', '>=', Carbon::parse($d)->startOfDay()))
            ->when($to, fn ($q, $d) => $q->where('bookings.time_start', '<=', Carbon::parse($d)->endOfDay()))
            ->selectRaw('bookings.house_id, avg(reviews.rating) as avg_rating, count(*) as reviews_count')
            ->groupBy('bookings.house_id')
            ->get()
            ->keyBy('house_id');

        $rows = House::withTrashed()->orderBy('name')->get()->map(function (House $house) use ($bookings, $ratings) {
            $b = $bookings->get($house->id);
            $r = $ratings->get($house->id);

            return $this->row($house->name, $b?->total, $b?->confirmed, $b?->pending, $b?->cancelled, $b?->revenue, $r?->avg_rating, $r?->reviews_count);
        })->filter(fn ($row) => $row['total'] > 0 || $row['reviews'] > 0)->values();

        $total = $this->row(
            'Все домики',
            $rows->sum('total'), $rows->sum('confirmed'), $rows->sum('pending'), $rows->sum('cancelled'), $rows->sum('revenue'),
            $ratings->sum(fn ($r) => $r->avg_rating * $r->reviews_count) / max($ratings->sum('reviews_count'), 1) ?: null,
            $ratings->sum('reviews_count'),
        );

        return ['total' => $total, 'houses' => $rows, 'maxRevenue' => (float) $rows->max('revenue')];
    }

    private function row(string $name, $total, $confirmed, $pending, $cancelled, $revenue, $rating, $reviews): array
    {
        $confirmed = (int) $confirmed;
        $revenue = (float) $revenue;

        return [
            'name' => $name,
            'total' => (int) $total,
            'confirmed' => $confirmed,
            'pending' => (int) $pending,
            'cancelled' => (int) $cancelled,
            'revenue' => $revenue,
            'avg_check' => $confirmed > 0 ? $revenue / $confirmed : null,
            'rating' => $rating !== null ? (float) $rating : null,
            'reviews' => (int) $reviews,
        ];
    }
}
