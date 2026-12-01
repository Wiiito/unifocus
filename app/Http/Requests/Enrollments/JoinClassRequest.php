<?php

namespace App\Http\Requests\Enrollments;

use App\Models\ClassGroup;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Entrar nas matérias de uma turma compartilhada. Só valem turmas da
 * instituição à qual o estudante está vinculado: as demais "não existem".
 */
class JoinClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_group_ids' => ['required', 'array', 'max:20'],
            'class_group_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('class_groups', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn (Builder $query) => $query->where('is_personal', false)->whereIn(
                        'academic_term_id',
                        fn (Builder $terms) => $terms->select('id')
                            ->from('academic_terms')
                            ->whereIn('institution_id', $this->user()->activeInstitutionIds()),
                    )),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** Repetir a matéria vale; duas vezes no mesmo período, não. */
                $alreadyTaken = $this->classGroups()->first(fn (ClassGroup $classGroup): bool => $this->user()->enrollments()
                    ->whereHas('classGroup', fn ($query) => $query
                        ->where('subject_id', $classGroup->subject_id)
                        ->where('academic_term_id', $classGroup->academic_term_id))
                    ->exists());

                if ($alreadyTaken) {
                    $validator->errors()->add('class_group_ids', __('Você já está matriculado em :subject neste período.', [
                        'subject' => $alreadyTaken->subject->name,
                    ]));
                }
            },
        ];
    }

    /**
     * Turmas escolhidas. Lê o input (e não validated()) porque também é
     * usado no hook after, quando a validação ainda não terminou.
     *
     * @return Collection<int, ClassGroup>
     */
    public function classGroups(): Collection
    {
        return once(fn (): Collection => ClassGroup::query()
            ->with('subject')
            ->findMany((array) $this->input('class_group_ids', [])));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'class_group_ids' => __('matérias'),
            'class_group_ids.*' => __('matéria'),
        ];
    }
}
