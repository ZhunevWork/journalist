<?php

namespace App\Providers;

use App\Models\Accreditation;
use App\Models\Event;
use App\Models\Moderation;
use App\Models\Profile;
use App\Models\Notification;
use App\Models\User;
use App\Policies\AccreditationPolicy;
use App\Policies\EventPolicy;
use App\Policies\ModerationPolicy;
use App\Policies\ProfilePolicy;
use App\Policies\NotificationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Провайдер авторизации приложения.
 * Регистрирует политики доступа для доменных моделей.
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * Регистрация любых служб приложения.
     */
    public function register(): void
    {
        // Здесь можно регистрировать любые биндинги контейнера при необходимости
    }

    /**
     * Загрузка служб приложения.
     * Регистрируем политики доступа для моделей.
     */
    public function boot(): void
    {
        // Маппинг моделей на политики
        Gate::policy(Accreditation::class, AccreditationPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Moderation::class, ModerationPolicy::class);
        Gate::policy(Profile::class, ProfilePolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}