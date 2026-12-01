<?php

namespace App\Actions\Communities;

use App\Actions\Enrollments\SaveActivity;
use App\Enums\SubmissionStatus;
use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\SharedActivity;

/**
 * "Adicionar" uma sugestão: copia a atividade do colega para a turma pessoal
 * do estudante, já ligada ao mesmo grupo (e, portanto, aos comentários).
 * Entrega e nota não são copiadas: cada um registra as suas.
 */
class AdoptSharedActivity
{
    public function __construct(private SaveActivity $saveActivity) {}

    public function handle(Enrollment $enrollment, SharedActivity $sharedActivity, Activity $source): Activity
    {
        $sharedActivity->dismissedBy()->detach($enrollment->user_id);

        return $this->saveActivity->handle($enrollment, [
            'title' => $source->title,
            'description' => $source->description,
            'type' => $source->type->value,
            'max_points' => $source->max_points,
            'weight' => $source->weight,
            'due_at' => $source->due_at,
            'submission_status' => SubmissionStatus::Pending->value,
        ], new Activity([
            'class_group_id' => $enrollment->class_group_id,
            'created_by_user_id' => $enrollment->user_id,
            'shared_activity_id' => $sharedActivity->id,
        ]));
    }
}
