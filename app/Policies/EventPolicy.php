<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Event;

/**
 * Политика авторизации для модели Event.
 */
class EventPolicy
{
    /**
     * Просмотр списка событий.
     * Разрешено всем авторизованным пользователям (фильтрация в контроллере).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Просмотр конкретного события.
     * Разрешено всем авторизованным пользователям (контроллер обрабатывает статусы/видимость).
     */
    public function view(User $user, Event $event): bool
    {
        return true;
    }

    /**
     * Создание события.
     * Только администраторы и сотрудники пресс-службы.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN) ||
               $user->hasRole(User::ROLE_PRESS);
    }

    /**
     * Обновление события.
     * Только администраторы и сотрудники пресс-службы.
     */
    public function update(User $user, Event $event): bool
    {
        return $user->hasRole(User::ROLE_ADMIN) ||
               $user->hasRole(User::ROLE_PRESS);
    }

    /**
     * Удаление события.
     * Только администраторы.
     */
    public function delete(User $user, Event $event): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Восстановление события.
     * Только администраторы.
     */
    public function restore(User $user, Event $event): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Полное удаление события.
     * Только администраторы.
     */
    public function forceDelete(User $user, Event $event): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверяет, является ли пользователь журналистом (для фильтрации).
     */
    public function isJournalist(User $user): bool
    {
        return $user->hasRole(User::ROLE_JOURNALIST);
    }
}
