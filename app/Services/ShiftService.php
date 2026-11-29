<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Shift;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function create(array $data): Shift
    {
        $overlap = Shift::where('user_id', $data['user_id'])
            ->where('time_start', '<', $data['time_end'])
            ->where('time_end', '>', $data['time_start'])
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages(['time_start' => 'Смена пересекается с другой сменой сотрудника.']);
        }

        return Shift::create($data);
    }

    public function delete(Shift $shift): void
    {
        $assigned = $shift->user->assignments()
            ->where('time_start', '>=', $shift->time_start)
            ->where('time_end', '<=', $shift->time_end)
            ->where('time_end', '>', now())
            ->whereHas('booking', fn ($q) => $q->active())
            ->exists();

        if ($assigned) {
            throw new BusinessRuleException('В смене есть назначенные услуги.');
        }

        $shift->delete();
    }
}
