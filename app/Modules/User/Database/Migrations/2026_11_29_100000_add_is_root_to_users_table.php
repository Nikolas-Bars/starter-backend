<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            // Администратор (VPN, блокировка, сброс паролей). Ставится только руками в базе: ни API, ни команды его не меняют
            $table->boolean('is_root')->default(false)->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn('is_root');
        });
    }
};
