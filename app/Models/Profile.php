<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Модель профиля пользователя.
 * Содержит расширенную информацию о пользователе.
 */
class Profile extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, InteractsWithMedia;

    /**
     * Поля, доступные для массового заполнения.
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'birth_date',
        'passport_series',
        'passport_number',
        'passport_issued_date',
        'passport_issued_by',
        'passport_division_code',
        'birth_place',
        'type',
        'accreditation_type',
        'media_name',
        'media_link',
        'fan_card',
    ];

    /**
     * Преобразования типов.
     * @var array<string, string>
     */
    protected $casts = [
        'birth_date' => 'date',
        'passport_issued_date' => 'date',
    ];

    /**
     * Отношение обратное к пользователю.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Проверка наличия карты болельщика.
     */
    public function hasFanCard(): bool
    {
        return !empty($this->fan_card);
    }

    /**
     * Регистрация медиа коллекций.
     * Коллекция personal_photo для личного фото и documents для документов.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('personal_photo')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/jpg', 'image/png']);

        $this->addMediaCollection('documents')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/jpg', 'image/png']);
    }

    /**
     * Конвертации медиафайлов.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        // Миниатюра для личного фото
        if ($media?->collection_name === 'personal_photo') {
            $this->addMediaConversion('thumb')
                ->width(150)
                ->height(150)
                ->sharpen(10);
        }
    }
}
