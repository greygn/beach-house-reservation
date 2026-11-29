<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\HouseType;

class HouseTypeService
{
    public function delete(HouseType $houseType): void
    {
        if ($houseType->houses()->withTrashed()->exists()) {
            throw new BusinessRuleException('Тип используется домиками.');
        }

        $houseType->delete();
    }
}
