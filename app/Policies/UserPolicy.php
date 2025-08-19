<?php

namespace App\Policies;

use App\Models\User;

/**
 * Политика авторизации для модели User.
 * Определяет права доступа к операциям над пользователями.
 */
class UserPolicy
{
    /**
     * Просмотр списка пользователей.
     * Администраторы, пресс-служба и служба безопасности - могут. Журналисты - нет.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN) ||
               $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY);
    }

    /**
     * Просмотр конкретного пользователя.
     * Журналист может видеть только себя, остальные - любых пользователей.
     */
    public function view(User $user, User $target): bool
    {
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $user->id === $target->id;
        }

        return $user->hasRole(User::ROLE_ADMIN) ||
               $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY);
    }

    /**
     * Создание пользователя (через API не разрешено обычным пользователям).
     * Оставлено на будущее, по умолчанию только администраторы.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Обновление пользователя.
     * Журналист может обновлять только свои данные и только ограниченные поля.
     * Пресс-служба и безопасность - могут обновлять журналистов (например, в рамках модерации/меток),
     * Администраторы - любых пользователей.
     */
    public function update(User $user, User $target): bool
    {
        if ($user->hasRole(User::ROLE_ADMIN)) {
            return true;
        }

        if ($user->hasRole(User::ROLE_PRESS) || $user->hasRole(User::ROLE_SECURITY)) {
            return $target->hasRole(User::ROLE_JOURNALIST);
        }

        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $user->id === $target->id;
        }

        return false;
    }

    /**
     * Удаление пользователя.
     * Только администраторы.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Восстановление пользователя.
     * Только администраторы.
     */
    public function restore(User $user, User $target): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Полное удаление пользователя.
     * Только администраторы.
     */
    public function forceDelete(User $user, User $target): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }
}