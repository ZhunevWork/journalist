<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Moderation;

/**
 * Политика авторизации для модели Moderation.
 */
class ModerationPolicy
{
    /**
     * Просмотр списка записей модерации.
     * Доступно сотрудникам пресс-службы, службы безопасности и администраторам.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Просмотр конкретной записи модерации.
     * Журналисты видят только свои записи, остальные — любые.
     */
    public function view(User $user, Moderation $moderation): bool
    {
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $moderation->user_id === $user->id;
        }

        return $this->viewAny($user);
    }

    /**
     * Создание записи модерации.
     * Доступно сотрудникам и администраторам.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Обновление записи модерации.
     * Сотрудники пресс-службы и службы безопасности могут менять статусы,
     * администраторы — любые поля.
     */
    public function update(User $user, Moderation $moderation): bool
    {
        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Удаление записи модерации.
     * Только администраторы.
     */
    public function delete(User $user, Moderation $moderation): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Восстановление записи модерации.
     * Только администраторы.
     */
    public function restore(User $user, Moderation $moderation): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Полное удаление записи модерации.
     * Только администраторы.
     */
    public function forceDelete(User $user, Moderation $moderation): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверяет, может ли пользователь устанавливать одобрение пресс-службой.
     */
    public function canSetPressApproval(User $user): bool
    {
        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверяет, может ли пользователь устанавливать одобрение службой безопасности.
     */
    public function canSetSecurityApproval(User $user): bool
    {
        return $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверяет, может ли пользователь устанавливать любые поля.
     */
    public function canSetAllFields(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }
}
