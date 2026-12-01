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
        Schema::table('users', function (Blueprint $table) {
            /** {categoria: bool} do App\Enums\NotificationCategory. Categoria ausente = ligada. */
            $table->jsonb('notification_preferences')->nullable();

            /** Quando o app já perguntou se o estudante quer ativar as notificações. */
            $table->timestampTz('notifications_prompted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notification_preferences', 'notifications_prompted_at']);
        });
    }
};
