<?php

namespace App\Actions\Enrollments;

use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Matricula o estudante nas turmas compartilhadas escolhidas (ex.: as
 * matérias da CCN3). Ao contrário de EnrollInSubject, nenhuma turma é
 * criada: aulas e atividades já cadastradas pelos colegas passam a valer
 * para ele também.
 */
class JoinClass
{
    /**
     * @param  Collection<int, ClassGroup>  $classGroups
     * @return Collection<int, Enrollment>
     */
    public function handle(User $user, Collection $classGroups): Collection
    {
        return DB::transaction(fn (): Collection => $classGroups->map(
            fn (ClassGroup $classGroup): Enrollment => $classGroup->enrollments()->create([
                'user_id' => $user->id,
                'enrolled_at' => now(),
            ]),
        ));
    }
}
