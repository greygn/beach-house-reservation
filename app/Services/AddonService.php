<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Addon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AddonService
{
    public function __construct(private readonly PictureService $pictures)
    {
    }

    public function availability(Carbon $from, Carbon $to): Collection
    {
        return Addon::all()->map(fn (Addon $addon) => [
            'id' => $addon->id,
            'addon_name' => $addon->addon_name,
            'price_hour' => $addon->price_hour,
            'quantity' => $addon->quantity,
            'available' => $addon->availableBetween($from, $to),
        ]);
    }

    public function create(array $data, ?UploadedFile $picture): Addon
    {
        return Addon::create($this->pictures->apply($data, 'addons', null, $picture));
    }

    public function update(Addon $addon, array $data, ?UploadedFile $picture): Addon
    {
        if (isset($data['quantity']) && $data['quantity'] < $addon->quantity) {
            $reserved = $addon->peakReservedFuture();

            if ($data['quantity'] < $reserved) {
                throw new BusinessRuleException("Количество не может быть меньше уже забронированного ({$reserved}).", 422);
            }
        }

        $addon->update($this->pictures->apply($data, 'addons', $addon->picture, $picture));

        return $addon;
    }

    public function delete(Addon $addon): void
    {
        if ($addon->hasFutureBookings()) {
            throw new BusinessRuleException('Аддон используется в подтверждённых или будущих бронях.');
        }

        $addon->delete();
    }
}
