<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс сериализации записи модерации.
 */
class ModerationResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив для API.
     * Возвращает ключевые поля статусов модерации и временные метки.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'approved_by_press' => (bool) $this->approved_by_press,
            'approved_by_security' => (bool) $this->approved_by_security,
            'press_officer_id' => $this->press_officer_id,
            'security_officer_id' => $this->security_officer_id,
            'press_approved_at' => optional($this->press_approved_at)->toISOString(),
            'security_approved_at' => optional($this->security_approved_at)->toISOString(),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
