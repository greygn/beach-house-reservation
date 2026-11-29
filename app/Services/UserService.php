<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;

class UserService
{
    public function update(User $user, User $actor, array $data): User
    {
        if (array_key_exists('is_admin', $data)) {
            if ($user->is($actor) && ! $data['is_admin']) {
                throw new BusinessRuleException('Нельзя снять права администратора с самого себя.', 422);
            }
            $user->is_admin = $data['is_admin'];
            unset($data['is_admin']);
        }

        $user->fill($data)->save();

        return $user;
    }

    public function delete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new BusinessRuleException('Нельзя удалить самого себя.');
        }

        if ($user->bookings()->active()->where('time_end', '>', now())->exists()) {
            throw new BusinessRuleException('У пользователя есть активные или будущие брони.');
        }

        $user->delete();
    }
}
