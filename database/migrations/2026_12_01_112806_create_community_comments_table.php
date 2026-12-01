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
         * Comentários dos estudantes da comunidade. Sem atividade, é o mural
         * da matéria; com atividade, é a conversa sobre aquela atividade.
         */
        Schema::create('community_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shared_activity_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestampsTz();

            $table->index(['subject_community_id', 'shared_activity_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('community_comments');
    }
};
