<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\House;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;

class HouseService
{
    public function __construct(private readonly PictureService $pictures)
    {
    }

    public function query(int|string|null $houseTypeId = null): Builder
    {
        return House::with('houseType')
            ->when($houseTypeId, fn ($q, $id) => $q->where('house_type_id', $id));
    }

    public function create(array $data, ?UploadedFile $picture): House
    {
        return House::create($this->pictures->apply($data, 'houses', null, $picture))->load('houseType');
    }

    public function update(House $house, array $data, ?UploadedFile $picture): House
    {
        $house->update($this->pictures->apply($data, 'houses', $house->picture, $picture));

        return $house->load('houseType');
    }

    public function delete(House $house): void
    {
        if ($house->bookings()->active()->where('time_end', '>', now())->exists()) {
            throw new BusinessRuleException('У домика есть активные или будущие брони.');
        }

        $house->delete();
    }
}
