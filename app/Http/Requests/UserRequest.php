<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\User;

/**
 * Запрос валидации для создания/обновления пользователя.
 * Поддерживает контекстную валидацию в зависимости от роли текущего пользователя.
 */
class UserRequest extends FormRequest
{
    /**
     * Определяет, авторизован ли пользователь на выполнение запроса.
     */
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * Правила валидации запроса.
     * Для метода PUT/PATCH используются более гибкие правила.
     * Администраторы могут менять роль и верификацию.
     */
    public function rules(): array
    {
        /** @var User $current */
        $current = $this->user();
        $userId = $this->route('id') ?? optional($this->route('user'))->id; // поддержка разных сигнатур

        $base = [
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'string', 'min:8'],
        ];

        if ($current && $current->hasRole(User::ROLE_ADMIN)) {
            $base['role'] = ['sometimes', 'string', Rule::in([
                User::ROLE_JOURNALIST,
                User::ROLE_PRESS,
                User::ROLE_SECURITY,
                User::ROLE_ADMIN,
            ])];
            $base['is_verified'] = ['sometimes', 'boolean'];
        }

        return $base;
    }

    /**
     * Сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'email.email' => 'Некорректный адрес электронной почты.',
            'email.unique' => 'Пользователь с таким email уже существует.',
            'password.min' => 'Пароль должен содержать минимум 8 символов.',
            'role.in' => 'Недопустимая роль пользователя.',
        ];
    }
}