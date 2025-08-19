<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Модель события.
 */
class Event extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Поля, доступные для массового заполнения.
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'location',
        'type',
        'starts_at',
        'applications_end_at',
        'link_text',
        'link',
        'fan_card_required',
    ];

    /**
     * Преобразования типов.
     * @var array<string, string>
     */
    protected $casts = [
        'starts_at' => 'datetime',
        'applications_end_at' => 'datetime',
        'fan_card_required' => 'boolean',
    ];

    /**
     * Отношение: событие имеет много аккредитаций.
     */
    public function accreditations()
    {
        return $this->hasMany(Accreditation::class);
    }

    /**
     * Отношение: событие имеет много уведомлений.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
