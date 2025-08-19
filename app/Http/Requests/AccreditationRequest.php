<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Запрос для валидации данных заявки на аккредитацию.
 */
class AccreditationRequest extends FormRequest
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
            'event_id' => ($isUpdate ? 'sometimes' : 'required') . '|exists:events,id',
            'agreed_to_terms' => ($isUpdate ? 'sometimes' : 'required') . '|boolean',

            // Поля модерации (для сотрудников), опциональны при создании журналистом
            'approved_by_press' => 'nullable|boolean',
            'approved_by_security' => 'nullable|boolean',
            'press_officer_id' => 'nullable|exists:users,id',
            'security_officer_id' => 'nullable|exists:users,id',
            'press_approved_at' => 'nullable|date',
            'security_approved_at' => 'nullable|date',

            // Документы заявки
            'application_documents' => 'nullable|array',
            'application_documents.*' => 'file|mimes:pdf,jpeg,jpg,png|max:5120',
        ];
    }

    /**
     * Пользовательские сообщения об ошибках.
     */
    public function messages(): array
    {
        return [
            'event_id.required' => 'Необходимо указать событие.',
            'event_id.exists' => 'Указанное событие не найдено.',
            'agreed_to_terms.required' => 'Необходимо согласие с условиями.',
            'application_documents.*.mimes' => 'Документы должны быть в формате: pdf, jpeg, jpg, png.',
            'application_documents.*.max' => 'Размер каждого документа не должен превышать 5MB.',
        ];
    }
}
