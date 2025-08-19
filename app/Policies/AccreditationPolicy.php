<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Accreditation;

/**
 * Политика авторизации для модели Accreditation.
 */
class AccreditationPolicy
{
    /**
     * Проверка авторизации для просмотра списка заявок на аккредитацию.
     * Журналисты видят только свои заявки, остальные роли — все заявки.
     */
    public function viewAny(User $user): bool
    {
        return true; // Все авторизованные пользователи могут смотреть список
    }

    /**
     * Проверка авторизации для просмотра конкретной заявки на аккредитацию.
     * Журналисты видят только свои заявки.
     */
    public function view(User $user, Accreditation $accreditation): bool
    {
        // Журналист может видеть только свои заявки
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $accreditation->user_id === $user->id;
        }
        
        // Сотрудники и администраторы могут видеть все заявки
        return $user->hasRole(User::ROLE_PRESS) || 
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверка авторизации для создания заявки на аккредитацию.
     * Все авторизованные пользователи могут создавать заявки.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Проверка авторизации для обновления заявки на аккредитацию.
     * Журналисты могут обновлять только свои заявки.
     * Сотрудники могут модерировать заявки.
     */
    public function update(User $user, Accreditation $accreditation): bool
    {
        // Журналист может редактировать только свои заявки
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $accreditation->user_id === $user->id;
        }
        
        // Сотрудники и администраторы могут модерировать заявки
        return $user->hasRole(User::ROLE_PRESS) || 
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверка авторизации для удаления заявки на аккредитацию.
     * Только администраторы могут удалять заявки.
     */
    public function delete(User $user, Accreditation $accreditation): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверка авторизации для полного удаления заявки на аккредитацию.
     * Только администраторы.
     */
    public function forceDelete(User $user, Accreditation $accreditation): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Проверка авторизации для восстановления заявки на аккредитацию.
     * Только администраторы.
     */
    public function restore(User $user, Accreditation $accreditation): bool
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
     * Проверяет, является ли пользователь журналистом (для фильтрации).
     */
    public function isJournalist(User $user): bool
    {
        return $user->hasRole(User::ROLE_JOURNALIST);
    }
}
