<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для сериализации заявки на аккредитацию в API.
 */
class AccreditationResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив.
     * Возвращает основные поля заявки и ссылки на загруженные документы.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'approved_by_press' => (bool) $this->approved_by_press,
            'approved_by_security' => (bool) $this->approved_by_security,
            'press_officer_id' => $this->press_officer_id,
            'security_officer_id' => $this->security_officer_id,
            'press_approved_at' => optional($this->press_approved_at)->toISOString(),
            'security_approved_at' => optional($this->security_approved_at)->toISOString(),
            'agreed_to_terms' => (bool) $this->agreed_to_terms,
            'documents' => $this->when(true, function () {
                return $this->getMedia('application_documents')->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'name' => $media->file_name,
                        'url' => $media->getUrl(),
                        'mime_type' => $media->mime_type,
                        'size' => $media->size,
                    ];
                });
            }),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
