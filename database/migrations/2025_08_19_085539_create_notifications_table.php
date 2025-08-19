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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('Название');
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete()->comment('Событие');
            $table->dateTime('event_starts_at')->nullable()->comment('Дата и время начала события (денормализация)');
            $table->string('event_location')->nullable()->comment('Локация события (денормализация)');
            $table->text('text')->nullable()->comment('Текст уведомления');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
