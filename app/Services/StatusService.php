<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Status;

class StatusService
{
    public function update(Status $status, array $data): Status
    {
        if (isset($data['name']) && in_array($status->name, Status::SYSTEM, true) && $data['name'] !== $status->name) {
            throw new BusinessRuleException('Системный статус нельзя переименовать.');
        }

        $status->update($data);

        return $status;
    }

    public function delete(Status $status): void
    {
        if (in_array($status->name, Status::SYSTEM, true)) {
            throw new BusinessRuleException('Системный статус нельзя удалить.');
        }

        if ($status->reviews()->exists()) {
            throw new BusinessRuleException('Статус используется в отзывах.');
        }

        $status->delete();
    }
}
