<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Запрос для валидации данных профиля пользователя.
 */
class ProfileRequest extends FormRequest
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
        $isUpdate = $this->isMethod('patch') || $this->isMethod('put');
        
        return [
            'birth_date' => 'nullable|date|before:today',
            'passport_series' => 'nullable|string|max:10',
            'passport_number' => 'nullable|string|max:20',
            'passport_issued_date' => 'nullable|date|before_or_equal:today',
            'passport_issued_by' => 'nullable|string|max:255',
            'passport_division_code' => 'nullable|string|max:10',
            'birth_place' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:100',
            'accreditation_type' => 'nullable|string|max:100',
            'media_name' => 'nullable|string|max:255',
            'media_link' => 'nullable|url|max:500',
            'fan_card' => 'nullable|string|max:50',
            'personal_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'documents' => 'nullable|array',
            'documents.*' => 'file|mimes:pdf,jpeg,jpg,png|max:5120',
        ];
    }

    /**
     * Получить пользовательские сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'birth_date.before' => 'Дата рождения должна быть раньше сегодняшней даты.',
            'passport_issued_date.before_or_equal' => 'Дата выдачи паспорта не может быть в будущем.',
            'media_link.url' => 'Ссылка на СМИ должна быть корректным URL.',
            'personal_photo.image' => 'Файл должен быть изображением.',
            'personal_photo.mimes' => 'Личное фото должно быть в формате: jpeg, jpg, png.',
            'personal_photo.max' => 'Размер личного фото не должен превышать 2MB.',
            'documents.*.mimes' => 'Документы должны быть в формате: pdf, jpeg, jpg, png.',
            'documents.*.max' => 'Размер документа не должен превышать 5MB.',
        ];
    }
}
