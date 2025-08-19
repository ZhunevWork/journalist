<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    /**
     * Определить, может ли пользователь просматривать список уведомлений.
     * Доступно всем авторизованным пользователям.
     */
    public function viewAny(User $user): bool
    {
        return true; // Все авторизованные пользователи могут видеть уведомления
    }

    /**
     * Определить, может ли пользователь просматривать уведомление.
     * Доступно всем авторизованным пользователям.
     */
    public function view(User $user, Notification $notification): bool
    {
        return true; // Все авторизованные пользователи могут видеть уведомления
    }

    /**
     * Определить, может ли пользователь создавать уведомления.
     * Доступно только администраторам.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Определить, может ли пользователь обновлять уведомление.
     * Доступно только администраторам.
     */
    public function update(User $user, Notification $notification): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Определить, может ли пользователь удалять уведомление.
     * Доступно только администраторам.
     */
    public function delete(User $user, Notification $notification): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Определить, может ли пользователь восстанавливать уведомление.
     * Доступно только администраторам.
     */
    public function restore(User $user, Notification $notification): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }

    /**
     * Определить, может ли пользователь принудительно удалять уведомление.
     * Доступно только администраторам.
     */
    public function forceDelete(User $user, Notification $notification): bool
    {
        return $user->hasRole(User::ROLE_ADMIN);
    }
}