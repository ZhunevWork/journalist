<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Модель заявки на аккредитацию.
 */
class Accreditation extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, InteractsWithMedia;

    /**
     * Поля, доступные для массового заполнения.
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'event_id',
        'approved_by_press',
        'approved_by_security',
        'press_officer_id',
        'security_officer_id',
        'press_approved_at',
        'security_approved_at',
        'agreed_to_terms',
    ];

    /**
     * Преобразования типов.
     * @var array<string, string>
     */
    protected $casts = [
        'approved_by_press' => 'boolean',
        'approved_by_security' => 'boolean',
        'press_approved_at' => 'datetime',
        'security_approved_at' => 'datetime',
        'agreed_to_terms' => 'boolean',
    ];

    /**
     * Отношение к пользователю (журналисту).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Отношение к событию.
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Сотрудник пресс-службы.
     */
    public function pressOfficer()
    {
        return $this->belongsTo(User::class, 'press_officer_id');
    }

    /**
     * Сотрудник службы безопасности.
     */
    public function securityOfficer()
    {
        return $this->belongsTo(User::class, 'security_officer_id');
    }

    /**
     * Регистрация коллекции медиафайлов для заявлений.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('application_documents')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/jpg', 'image/png']);
    }
}
