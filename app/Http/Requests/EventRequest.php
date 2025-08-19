<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Запрос для валидации данных события.
 */
class EventRequest extends FormRequest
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
            'title' => ($isUpdate ? 'sometimes' : 'required') . '|string|max:255',
            'location' => ($isUpdate ? 'sometimes' : 'required') . '|string|max:255',
            'type' => ($isUpdate ? 'sometimes' : 'required') . '|string|max:100',
            'starts_at' => ($isUpdate ? 'sometimes' : 'required') . '|date|after:now',
            'applications_end_at' => ($isUpdate ? 'sometimes' : 'required') . '|date|after:now|after_or_equal:starts_at',
            'link_text' => 'nullable|string|max:255',
            'link' => 'nullable|url|max:500',
            'fan_card_required' => ($isUpdate ? 'sometimes' : 'required') . '|boolean',
        ];
    }

    /**
     * Пользовательские сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Название события обязательно.',
            'location.required' => 'Местоположение обязательно.',
            'type.required' => 'Тип события обязателен.',
            'starts_at.required' => 'Дата и время начала обязательны.',
            'starts_at.after' => 'Дата начала должна быть в будущем.',
            'applications_end_at.required' => 'Дата окончания приема заявок обязательна.',
            'applications_end_at.after' => 'Дата окончания приема заявок должна быть в будущем.',
            'applications_end_at.after_or_equal' => 'Дата окончания приема заявок не может быть раньше даты начала.',
            'link.url' => 'Ссылка должна быть корректным URL.',
            'fan_card_required.required' => 'Необходимо указать, требуется ли карта болельщика.',
        ];
    }
}
