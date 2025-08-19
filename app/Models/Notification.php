<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Модель уведомления о событии.
 */
class Notification extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Поля, доступные для массового заполнения.
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'event_id',
        'event_starts_at',
        'event_location',
        'text',
    ];

    /**
     * Преобразования типов.
     * @var array<string, string>
     */
    protected $casts = [
        'event_starts_at' => 'datetime',
    ];

    /**
     * Отношение к событию.
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
