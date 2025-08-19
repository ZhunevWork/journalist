<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс сериализации уведомления.
 */
class NotificationResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив для API.
     * Возвращает ключевые поля уведомления и дату начала события.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'event_id' => $this->event_id,
            'event_starts_at' => optional($this->event_starts_at)->toISOString(),
            'event_location' => $this->event_location,
            'text' => $this->text,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
