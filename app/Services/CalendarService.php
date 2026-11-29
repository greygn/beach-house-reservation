<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CalendarService
{
    public function week(Carbon $anyDay, ?int $houseId): array
    {
        $start = $anyDay->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = $start->copy()->addDays(7);

        $bookings = Booking::with(['user', 'house'])
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->when($houseId, fn ($q, $id) => $q->where('house_id', $id))
            ->where('time_start', '<', $end)
            ->where('time_end', '>', $start)
            ->orderBy('time_start')
            ->get();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $days[] = [
                'date' => $day,
                'today' => $day->isToday(),
                'segments' => $this->segments($bookings, $day),
            ];
        }

        return [
            'start' => $start,
            'end' => $end->copy()->subDay(),
            'prev' => $start->copy()->subWeek(),
            'next' => $start->copy()->addWeek(),
            'days' => $days,
            'count' => $bookings->count(),
        ];
    }

    private function segments(Collection $bookings, Carbon $day): Collection
    {
        $dayEnd = $day->copy()->addDay();
        $items = [];

        foreach ($bookings as $booking) {
            if ($booking->time_start >= $dayEnd || $booking->time_end <= $day) {
                continue;
            }

            $from = $booking->time_start->max($day);
            $to = $booking->time_end->min($dayEnd);

            $items[] = [
                'booking' => $booking,
                'from' => $from,
                'to' => $to,
                'top' => $from->diffInMinutes($day, true) / 1440 * 100,
                'height' => max($from->diffInMinutes($to, true) / 1440 * 100, 1.5),
                'continues_before' => $booking->time_start < $day,
                'continues_after' => $booking->time_end > $dayEnd,
            ];
        }

        return $this->assignLanes(collect($items));
    }

    private function assignLanes(Collection $items): Collection
    {
        $laneEnds = [];

        $items = $items->sortBy('from')->values()->map(function ($item) use (&$laneEnds) {
            foreach ($laneEnds as $lane => $end) {
                if ($end <= $item['from']) {
                    $laneEnds[$lane] = $item['to'];
                    return $item + ['lane' => $lane];
                }
            }
            $laneEnds[] = $item['to'];

            return $item + ['lane' => count($laneEnds) - 1];
        });

        $lanes = max(count($laneEnds), 1);

        return $items->map(fn ($item) => $item + ['lanes' => $lanes]);
    }
}
