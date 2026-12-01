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
        /**
         * Agrupa as atividades parecidas que estudantes diferentes cadastraram
         * nas turmas pessoais (a "mesma" prova vista por cada um).
         */
        Schema::create('shared_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_community_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('shared_activity_id')->nullable()->after('lesson_id')->constrained()->nullOnDelete();
        });

        /** "Não tenho essa atividade": a sugestão some só para quem dispensou. */
        Schema::create('shared_activity_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shared_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();

            $table->unique(['shared_activity_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shared_activity_dismissals');

        Schema::table('activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shared_activity_id');
        });

        Schema::dropIfExists('shared_activities');
    }
};
