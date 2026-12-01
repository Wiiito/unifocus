<?php

namespace App\Support\Communities;

use App\Models\Activity;
use App\Models\SharedActivity;

/**
 * Atividade que colegas da comunidade cadastraram e o estudante ainda não.
 * $activity é a versão mais recente entre as dos colegas.
 */
final readonly class ActivitySuggestion
{
    public function __construct(
        public SharedActivity $sharedActivity,
        public Activity $activity,
        public int $classmatesCount,
        public int $commentsCount,
    ) {}
}
