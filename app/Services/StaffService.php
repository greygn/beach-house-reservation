<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\User;
use Illuminate\Support\Collection;

class StaffService
{
    public function create(array $data): User
    {
        $staff = new User($data);
        $staff->is_staff = true;
        $staff->save();

        return $staff;
    }

    public function withAvailabilityData(): Collection
    {
        return User::where('is_staff', true)
            ->with([
                'shifts' => fn ($q) => $q->where('time_end', '>', now()),
                'assignments' => fn ($q) => $q->whereHas('booking', fn ($b) => $b->active()),
            ])
            ->orderBy('name')
            ->get();
    }

    public function availableForSlot(BookingService $slot, Collection $staff): Collection
    {
        return $staff->filter(fn (User $member) => $member->shifts->contains(
                fn ($s) => $s->time_start <= $slot->time_start && $s->time_end >= $slot->time_end
            )
            && ! $member->assignments->contains(
                fn ($a) => $a->id !== $slot->id && $a->time_start < $slot->time_end && $a->time_end > $slot->time_start
            ))->values();
    }

    public function approvalPlan(Booking $booking, Collection $staff): array
    {
        $slots = $booking->services->mapWithKeys(fn ($slot) => [$slot->id => $this->availableForSlot($slot, $staff)]);
        $pool = $slots->flatten()->unique('id');

        return [
            'slots' => $slots,
            'needed' => $slots->count(),
            'free' => $pool->count(),
            'ready' => $slots->every(fn ($list) => $list->isNotEmpty()) && $pool->count() >= $slots->count(),
        ];
    }

    public function schedule(User $user): array
    {
        return [
            'shifts' => $user->shifts()->where('time_end', '>', now())->orderBy('time_start')->get(),
            'assignments' => $user->assignments()
                ->whereHas('booking', fn ($q) => $q->active())
                ->where('time_end', '>', now())
                ->with(['service', 'booking.house'])
                ->orderBy('time_start')
                ->get(),
        ];
    }
}
