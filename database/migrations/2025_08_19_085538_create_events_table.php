<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('Название');
            $table->string('location')->comment('Локация');
            $table->enum('type', ['Матч', 'Пресс конференция', 'Другое'])->comment('Тип мероприятия');
            $table->dateTime('starts_at')->comment('Дата и время начала');
            $table->dateTime('applications_end_at')->nullable()->comment('Окончание приема заявок');
            $table->string('link_text')->nullable()->comment('Текст ссылки');
            $table->string('link')->nullable()->comment('Ссылка');
            $table->boolean('fan_card_required')->default(false)->comment('Обязательна карта болельщика');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
