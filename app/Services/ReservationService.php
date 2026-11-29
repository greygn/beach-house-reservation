<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\House;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function adminQuery(array $filters): Builder
    {
        return Booking::with(['user', 'house', 'addons', 'services.service', 'review'])->filter($filters);
    }

    public function create(User $user, array $data): Booking
    {
        $from = Carbon::parse($data['time_start']);
        $to = Carbon::parse($data['time_end']);
        $requested = collect($data['addons'] ?? [])
            ->mapWithKeys(fn ($a) => [(int) $a['addon_id'] => (int) ($a['quantity'] ?? 1)]);

        $booking = DB::transaction(function () use ($user, $data, $from, $to, $requested) {
            $house = House::lockForUpdate()->findOrFail($data['house_id']);

            if ($this->houseIsBusy($house, $from, $to)) {
                throw ValidationException::withMessages([
                    'time_start' => 'Домик уже забронирован на этот период.',
                ]);
            }

            if ($data['guests'] > $house->capacity) {
                throw ValidationException::withMessages([
                    'guests' => "Вместимость домика: {$house->capacity} чел.",
                ]);
            }

            $hours = (int) ceil($from->diffInMinutes($to, true) / 60);
            $services = Service::whereIn('id', collect($data['services'] ?? [])->pluck('service_id'))->get()->keyBy('id');
            $servicesPrice = collect($data['services'] ?? [])->sum(fn ($s) => $services[$s['service_id']]->price_hour * $hours);

            $addons = Addon::whereIn('id', $requested->keys())->orderBy('id')->lockForUpdate()->get();
            $addonsPrice = 0;

            foreach ($addons as $addon) {
                $qty = $requested[$addon->id];
                $available = $addon->availableBetween($from, $to);

                if ($qty > $available) {
                    throw ValidationException::withMessages([
                        'addons' => "Аддон «{$addon->addon_name}» недоступен на этот период (доступно: {$available}).",
                    ]);
                }

                $addonsPrice += $addon->price_hour * $hours * $qty;
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'house_id' => $house->id,
                'time_start' => $from,
                'time_end' => $to,
                'guests' => $data['guests'],
                'status' => BookingStatus::Pending,
                'total_price' => round($this->housePrice($house, $hours) + $addonsPrice + $servicesPrice, 2),
            ]);

            foreach ($data['services'] ?? [] as $s) {
                $booking->services()->create([
                    'service_id' => $s['service_id'],
                    'time_start' => $from,
                    'time_end' => $to,
                    'price' => $services[$s['service_id']]->price_hour * $hours,
                ]);
            }

            $booking->addons()->attach(
                $requested->map(fn ($qty) => ['quantity' => $qty])->all()
            );

            return $booking;
        });

        return $booking->load(['house', 'addons', 'services.service']);
    }

    public function approve(Booking $booking, array $assignments): Booking
    {
        DB::transaction(function () use ($booking, $assignments) {
            $house = House::lockForUpdate()->findOrFail($booking->house_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::Pending || $booking->time_end->isPast()) {
                throw ValidationException::withMessages(['booking' => 'Подтвердить можно только ожидающую бронь.']);
            }

            if ($this->houseIsBusy($house, $booking->time_start, $booking->time_end)) {
                throw ValidationException::withMessages(['booking' => 'Домик уже занят на этот период.']);
            }

            foreach ($booking->addons as $addon) {
                $available = $addon->availableBetween($booking->time_start, $booking->time_end);

                if ($addon->pivot->quantity > $available) {
                    throw ValidationException::withMessages([
                        'booking' => "Аддон «{$addon->addon_name}» недоступен на этот период (доступно: {$available}).",
                    ]);
                }
            }

            $booking->update(['status' => BookingStatus::Active]);

            foreach ($booking->services as $slot) {
                $staff = User::find($assignments[$slot->id] ?? null);

                if (! $staff || ! $slot->canBeTakenBy($staff)) {
                    throw ValidationException::withMessages([
                        'assignments' => "Назначьте на услугу «{$slot->service->name}» свободного сотрудника, чья смена покрывает весь период брони.",
                    ]);
                }

                $slot->update(['user_id' => $staff->id]);
            }
        });

        return $booking->refresh()->load(['house', 'addons', 'services.service', 'services.staff']);
    }

    public function assertPayable(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::Active) {
            throw new BusinessRuleException('Оплатить можно только подтверждённую бронь.');
        }

        if ($booking->paid_at) {
            throw new BusinessRuleException('Бронь уже оплачена.');
        }
    }

    public function pay(Booking $booking): Booking
    {
        $this->assertPayable($booking);

        $booking->update(['paid_at' => now()]);

        return $booking;
    }

    public function cancel(Booking $booking): Booking
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw new BusinessRuleException('Бронь уже отменена.');
        }

        if ($booking->time_end->isPast()) {
            throw new BusinessRuleException('Завершённую бронь нельзя отменить.');
        }

        $booking->update(['status' => BookingStatus::Cancelled]);

        return $booking->load(['house', 'addons']);
    }

    private function houseIsBusy(House $house, Carbon $from, Carbon $to): bool
    {
        return $house->bookings()
            ->active()
            ->where('time_start', '<', $to)
            ->where('time_end', '>', $from)
            ->exists();
    }

    private function housePrice(House $house, int $hours): float
    {
        $days = intdiv($hours, 24);
        $rest = $hours % 24;

        return $days * $house->price_day + $rest * $house->price_hour;
    }
}
