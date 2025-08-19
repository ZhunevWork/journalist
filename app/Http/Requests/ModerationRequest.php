<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Запрос для валидации данных модерации пользователя.
 */
class ModerationRequest extends FormRequest
{
    /**
     * Определяет, авторизован ли пользователь для выполнения этого запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Получает правила валидации для запроса.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'approved_by_press' => 'nullable|boolean',
            'approved_by_security' => 'nullable|boolean',
            'press_officer_id' => 'nullable|exists:users,id',
            'security_officer_id' => 'nullable|exists:users,id',
            'press_approved_at' => 'nullable|date',
            'security_approved_at' => 'nullable|date',
        ];
    }

    /**
     * Пользовательские сообщения об ошибках.
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Необходимо указать пользователя.',
            'user_id.exists' => 'Указанный пользователь не найден.',
            'press_officer_id.exists' => 'Указанный сотрудник пресс-службы не найден.',
            'security_officer_id.exists' => 'Указанный сотрудник безопасности не найден.',
        ];
    }
}
