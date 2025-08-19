<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Модель модерации профиля/данных журналиста.
 */
class Moderation extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Поля, доступные для массового заполнения.
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'approved_by_press',
        'approved_by_security',
        'press_officer_id',
        'security_officer_id',
        'press_approved_at',
        'security_approved_at',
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
    ];

    /**
     * Журналист, чьи данные модерируются.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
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
}
