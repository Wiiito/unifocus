<?php

namespace App\Actions\Enrollments;

use App\Models\Enrollment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Atualiza os dados da turma e a situação da matrícula. Na turma
 * compartilhada só a logística (sala, horário, total de aulas) é editável:
 * nome, período e regras de aprovação vêm da instituição e valem para todos.
 */
class UpdateEnrollment
{
    /**
     * Campos da turma compartilhada que qualquer aluno matriculado define.
     */
    public const SHARED_CLASS_GROUP_ATTRIBUTES = ['room', 'schedule', 'total_classes'];

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Enrollment $enrollment, array $data): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data): Enrollment {
            $classGroup = $enrollment->classGroup;

            if ($classGroup->is_personal) {
                $classGroupAttributes = Arr::only($data, EnrollInSubject::CLASS_GROUP_ATTRIBUTES);
                $classGroupAttributes['name'] = ($data['name'] ?? null) ?: $classGroup->name;
            } else {
                $classGroupAttributes = Arr::only($data, self::SHARED_CLASS_GROUP_ATTRIBUTES);
            }

            $classGroup->update($classGroupAttributes);
            $enrollment->update(Arr::only($data, ['status']));

            return $enrollment;
        });
    }
}
