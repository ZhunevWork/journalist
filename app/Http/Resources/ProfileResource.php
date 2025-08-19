<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ресурс для сериализации профиля пользователя в API.
 */
class ProfileResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив.
     * Возвращает основные поля профиля и ссылки на медиафайлы.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'birth_date' => optional($this->birth_date)->toDateString(),
            'passport_series' => $this->passport_series,
            'passport_number' => $this->passport_number,
            'passport_issued_date' => optional($this->passport_issued_date)->toDateString(),
            'passport_issued_by' => $this->passport_issued_by,
            'passport_division_code' => $this->passport_division_code,
            'birth_place' => $this->birth_place,
            'type' => $this->type,
            'accreditation_type' => $this->accreditation_type,
            'media_name' => $this->media_name,
            'media_link' => $this->media_link,
            'fan_card' => $this->fan_card,
            'personal_photo_url' => $this->getFirstMediaUrl('personal_photo') ?: null,
            'personal_photo_thumb_url' => $this->getFirstMediaUrl('personal_photo', 'thumb') ?: null,
            'documents' => $this->when(true, function () {
                return $this->getMedia('documents')->map(function ($media) {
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
