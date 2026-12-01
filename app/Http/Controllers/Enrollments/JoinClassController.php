<?php

namespace App\Http\Controllers\Enrollments;

use App\Actions\Enrollments\JoinClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollments\JoinClassRequest;
use App\Models\ClassGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Turmas compartilhadas das instituições do estudante (ex.: CCN3), agrupadas
 * por período e nome: entrar numa turma matricula nas matérias dela.
 */
class JoinClassController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();

        $classes = ClassGroup::query()
            ->shared()
            ->whereHas('academicTerm', fn ($query) => $query
                ->whereIn('institution_id', $user->activeInstitutionIds())
                ->whereDate('ends_on', '>=', today()))
            ->with(['subject', 'academicTerm.institution'])
            ->get()
            ->sortBy(fn (ClassGroup $classGroup): string => $classGroup->subject->name)
            ->groupBy(fn (ClassGroup $classGroup): string => $classGroup->academic_term_id.'|'.$classGroup->name)
            ->sortBy([
                fn (Collection $first, Collection $second): int => $second->first()->academicTerm->starts_on <=> $first->first()->academicTerm->starts_on,
                fn (Collection $first, Collection $second): int => strnatcasecmp($first->first()->name, $second->first()->name),
            ]);

        /** "matéria|período" que o estudante já cursa: não pode entrar de novo. */
        $takenSubjects = ClassGroup::query()
            ->whereHas('enrollments', fn ($query) => $query->whereBelongsTo($user))
            ->get(['subject_id', 'academic_term_id'])
            ->map(fn (ClassGroup $classGroup): string => $classGroup->subject_id.'|'.$classGroup->academic_term_id)
            ->all();

        return view('enrollments.join', [
            'classes' => $classes,
            'takenSubjects' => $takenSubjects,
        ]);
    }

    public function store(JoinClassRequest $request, JoinClass $joinClass): RedirectResponse
    {
        $enrollments = $joinClass->handle($request->user(), $request->classGroups());

        return redirect()->route('enrollments.index')->with('flash', trans_choice(
            '{1} Você entrou na turma: :count matéria adicionada.|[2,*] Você entrou na turma: :count matérias adicionadas.',
            $enrollments->count(),
        ));
    }
}
