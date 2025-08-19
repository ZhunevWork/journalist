<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Profile;

/**
 * Политика авторизации для модели Profile.
 */
class ProfilePolicy
{
    /**
     * Просмотр списка профилей.
     * Журналисты видят только свой профиль через контроллер (фильтрация),
     * но общая авторизация позволяет запрашивать список.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Просмотр конкретного профиля.
     * Журналист может видеть только свой профиль.
     */
    public function view(User $user, Profile $profile): bool
    {
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $profile->user_id === $user->id;
        }

        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Создание профиля.
     * Любой авторизованный пользователь может попытаться создать профиль
     * (контроллер ограничивает журналиста одним профилем по бизнес-логике).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Обновление профиля.
     * Журналист может редактировать только свой профиль.
     */
    public function update(User $user, Profile $profile): bool
    {
        if ($user->hasRole(User::ROLE_JOURNALIST)) {
            return $profile->user_id === $user->id;
        }

        return $user->hasRole(User::ROLE_PRESS) ||
               $user->hasRole(User::ROLE_SECURITY) ||
               $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Удаление профиля.
     * Только администраторы могут удалять профиль.
     */
    public function delete(User $user, Profile $profile): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Восстановление профиля (soft delete).
     */
    public function restore(User $user, Profile $profile): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Полное удаление профиля.
     */
    public function forceDelete(User $user, Profile $profile): bool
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
