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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade')
                ->comment('Связь с пользователем');
            $table->date('birth_date')->nullable()->comment('Дата рождения');
            $table->string('passport_series', 4)->nullable()->comment('Серия паспорта');
            $table->string('passport_number', 6)->nullable()->comment('Номер паспорта');
            $table->date('passport_issued_date')->nullable()->comment('Дата выдачи паспорта');
            $table->string('passport_issued_by')->nullable()->comment('Кем выдан паспорт');
            $table->string('passport_division_code', 7)->nullable()->comment('Код подразделения');
            $table->string('birth_place')->nullable()->comment('Место рождения');
            $table->enum('type', ['СМИ', 'Блогер/Фотограф'])->nullable()->comment('Тип');
            $table->enum('accreditation_type', ['Пресса', 'Фото'])->nullable()->comment('Тип аккредитации');
            $table->string('media_name')->nullable()->comment('Наименование СМИ');
            $table->string('media_link')->nullable()->comment('Ссылка на ресурс');
            $table->string('fan_card')->nullable()->comment('Карта болельщика');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
