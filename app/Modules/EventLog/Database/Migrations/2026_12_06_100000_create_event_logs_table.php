<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('event_logs', static function (Blueprint $table): void {
            $table->id();
            // Когда случилось: для событий клиента — по его часам (расхождение в context.clock_skew_ms)
            $table->dateTime('occurred_at', 3)->index();
            // server — запрос к API, socket — сервер сигнализации, android | ios | web — клиенты
            $table->string('source', 16);
            $table->string('event', 64);
            $table->string('level', 8)->default('info');
            // Без внешних ключей: журнал переживает удаление пользователя и токена
            $table->unsignedBigInteger('user_id')->nullable();
            // Случайный id установки приложения или браузера: связывает события до входа и после выхода
            $table->string('device_id', 64)->nullable();
            $table->unsignedBigInteger('token_id')->nullable()->index();
            $table->string('app_version', 32)->nullable();
            $table->string('ip', 45)->nullable();
            $table->json('context')->nullable();
            $table->timestamp('created_at', 3)->nullable();

            $table->index(['user_id', 'occurred_at', 'id']);
            $table->index(['device_id', 'occurred_at', 'id']);
            // Устройства пользователя (ListUserDevicesTask)
            $table->index(['user_id', 'event', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_logs');
    }
};
