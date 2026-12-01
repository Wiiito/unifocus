<?php

namespace App\Models;

use Database\Factories\SubjectCommunityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Estudantes da mesma instituição cursando a mesma matéria. Cada estudante
 * tem a própria turma pessoal; a comunidade é o que liga essas turmas.
 */
#[Fillable(['subject_id', 'institution_id'])]
class SubjectCommunity extends Model
{
    /** @use HasFactory<SubjectCommunityFactory> */
    use HasFactory;

    /**
     * Comunidade da matrícula, ou NULL quando o estudante não está vinculado
     * à instituição da matéria (sem instituição não há com quem compartilhar).
     *
     * A instituição vem da matéria; numa matéria do catálogo geral, do período
     * ou, sem período, do primeiro vínculo ativo do estudante.
     */
    public static function forEnrollment(Enrollment $enrollment): ?self
    {
        $classGroup = $enrollment->classGroup;
        $activeInstitutionIds = $enrollment->user->activeInstitutionIds();

        $institutionId = $classGroup->subject?->institution_id
            ?? $classGroup->academicTerm?->institution_id
            ?? (empty($activeInstitutionIds) ? null : min($activeInstitutionIds));

        if ($institutionId === null || ! in_array($institutionId, $activeInstitutionIds, true)) {
            return null;
        }

        return self::query()->firstOrCreate([
            'subject_id' => $classGroup->subject_id,
            'institution_id' => $institutionId,
        ]);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<SharedActivity, $this>
     */
    public function sharedActivities(): HasMany
    {
        return $this->hasMany(SharedActivity::class);
    }

    /**
     * Mural da matéria: os comentários que não são sobre uma atividade.
     *
     * @return HasMany<CommunityComment, $this>
     */
    public function boardComments(): HasMany
    {
        return $this->hasMany(CommunityComment::class)->whereNull('shared_activity_id');
    }
}
