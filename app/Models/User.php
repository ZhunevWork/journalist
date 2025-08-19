<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * Класс модели пользователя.
 * Определяет атрибуты, преобразования и отношения.
 */
class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Возможные роли пользователя.
     */
    public const ROLE_JOURNALIST = 'Журналист';
    public const ROLE_PRESS = 'Пресс служба';
    public const ROLE_SECURITY = 'Служба безопасности';
    public const ROLE_ADMIN = 'Администратор';

    /**
     * Атрибуты, доступные для массового назначения.
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'middle_name',
        'email',
        'phone',
        'password',
        'role',
        'is_verified',
        'agreed_to_terms',
    ];

    /**
     * Атрибуты, скрываемые при сериализации.
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Преобразования типов.
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_verified' => 'boolean',
        'agreed_to_terms' => 'boolean',
    ];

    /**
     * Отношение один-к-одному с профилем.
     */
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Отношение один-ко-многим с аккредитациями.
     */
    public function accreditations()
    {
        return $this->hasMany(Accreditation::class);
    }

    /**
     * Проверка роли пользователя.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Реализация интерфейса JWTSubject: возвращает идентификатор JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Реализация интерфейса JWTSubject: дополнительные клеймы.
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role,
            'email' => $this->email,
        ];
    }
}
