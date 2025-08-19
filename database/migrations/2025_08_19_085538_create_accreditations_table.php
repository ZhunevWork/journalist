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
        Schema::create('accreditations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('Журналист');
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade')->comment('Событие');
            $table->boolean('approved_by_press')->default(false)->comment('Одобрено пресс службой');
            $table->boolean('approved_by_security')->default(false)->comment('Одобрено службой безопасности');
            $table->foreignId('press_officer_id')->nullable()->constrained('users')->nullOnDelete()->comment('Сотрудник пресс службы');
            $table->foreignId('security_officer_id')->nullable()->constrained('users')->nullOnDelete()->comment('Сотрудник службы безопасности');
            $table->timestamp('press_approved_at')->nullable()->comment('Дата и время одобрения пресс службой');
            $table->timestamp('security_approved_at')->nullable()->comment('Дата и время одобрения службой безопасности');
            $table->boolean('agreed_to_terms')->default(false)->comment('Согласие с правилами сервиса');
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['user_id', 'event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accreditations');
    }
};
