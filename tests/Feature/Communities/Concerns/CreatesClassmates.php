<?php

namespace Tests\Feature\Communities\Concerns;

use App\Enums\SubmissionStatus;
use App\Models\Activity;
use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Subject;
use App\Models\User;

trait CreatesClassmates
{
    /**
     * Estudante vinculado à instituição e matriculado (turma pessoal) na matéria.
     */
    private function student(Institution $institution, Subject $subject): Enrollment
    {
        $user = User::factory()->create();
        $user->memberships()->create(['institution_id' => $institution->id]);

        return Enrollment::factory()->create([
            'user_id' => $user->id,
            'class_group_id' => ClassGroup::factory()->create([
                'subject_id' => $subject->id,
                'created_by_user_id' => $user->id,
            ])->id,
        ]);
    }

    /**
     * Cadastra a atividade pelo formulário, como o estudante faria.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function registerActivity(Enrollment $enrollment, array $overrides = []): Activity
    {
        $this->actingAs($enrollment->user)
            ->post(route('enrollments.activities.store', $enrollment), [
                'title' => 'Prova 1',
                'type' => 'exam',
                'max_points' => 30,
                'due_at' => '2026-12-10 19:00',
                'submission_status' => SubmissionStatus::Pending->value,
                ...$overrides,
            ])
            ->assertSessionHasNoErrors();

        return $enrollment->activities()->latest('id')->first();
    }
}
