<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Service;

class ServiceCatalog
{
    public function delete(Service $service): void
    {
        if ($service->hasFutureBookings()) {
            throw new BusinessRuleException('Услуга используется в ожидающих или подтверждённых будущих бронях.');
        }

        $service->delete();
    }
}
