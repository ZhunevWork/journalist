<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для сериализации события в API.
 */
class EventResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив.
     * Возвращает основные поля события.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'location' => $this->location,
            'type' => $this->type,
            'starts_at' => optional($this->starts_at)->toISOString(),
            'applications_end_at' => optional($this->applications_end_at)->toISOString(),
            'link_text' => $this->link_text,
            'link' => $this->link,
            'fan_card_required' => (bool) $this->fan_card_required,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
