<?php

namespace App\Actions\Communities;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Enrollment;
use App\Models\SharedActivity;
use App\Models\SubjectCommunity;
use Illuminate\Support\Str;

/**
 * Liga a atividade de um estudante às atividades parecidas que colegas da
 * mesma comunidade cadastraram, criando o grupo (SharedActivity) quando ela
 * é a primeira. É o que alimenta as sugestões e os comentários.
 *
 * Parecidas = mesmo tipo e
 *  - mesmo título (sem acento, caixa e pontuação), ou
 *  - mesmo dia de prazo, sendo avaliação (prova, recuperação, quiz), ou
 *  - mesmo dia de prazo e títulos semelhantes, nos demais tipos (duas
 *    tarefas no mesmo dia costumam ser coisas diferentes).
 */
class LinkSharedActivity
{
    /** Semelhança mínima de título (similar_text, em %) para tarefas do mesmo dia. */
    private const SAME_DAY_TITLE_SIMILARITY = 60;

    private const SAME_DAY_TYPES = [ActivityType::Exam, ActivityType::Recovery, ActivityType::Quiz];

    public function handle(Enrollment $enrollment, Activity $activity): void
    {
        $community = SubjectCommunity::forEnrollment($enrollment);

        if ($community === null) {
            return;
        }

        $match = $this->findMatch($community, $enrollment, $activity);
        $current = $activity->sharedActivity;

        if ($match !== null) {
            $sharedActivityId = $match->id;
        } elseif ($current !== null && $current->subject_community_id === $community->id && $this->isAlone($current, $activity)) {
            /** Sozinha no grupo: mantém, para não perder os comentários. */
            $sharedActivityId = $current->id;
        } else {
            $sharedActivityId = $community->sharedActivities()->create()->id;
        }

        if ($activity->shared_activity_id !== $sharedActivityId) {
            $activity->forceFill(['shared_activity_id' => $sharedActivityId])->saveQuietly();
        }
    }

    /**
     * Grupo de outro estudante com uma atividade parecida. O grupo atual vem
     * primeiro, para que editar a atividade não a tire da conversa à toa.
     */
    private function findMatch(SubjectCommunity $community, Enrollment $enrollment, Activity $activity): ?SharedActivity
    {
        $candidates = Activity::query()
            ->whereKeyNot($activity->id)
            ->where('type', $activity->type)
            ->whereHas('sharedActivity', fn ($query) => $query->whereBelongsTo($community, 'community'))
            ->fromCommunityMembers($community, except: $enrollment->user)
            ->with('sharedActivity')
            ->get()
            ->filter(fn (Activity $candidate): bool => $this->isSimilar($activity, $candidate))
            ->sortBy(fn (Activity $candidate): int => $candidate->shared_activity_id === $activity->shared_activity_id ? 0 : 1);

        foreach ($candidates as $candidate) {
            /** Duas atividades do mesmo estudante nunca são a mesma atividade. */
            $alreadyHasOne = $candidate->sharedActivity->activities()
                ->whereKeyNot($activity->id)
                ->where('class_group_id', $enrollment->class_group_id)
                ->exists();

            if (! $alreadyHasOne) {
                return $candidate->sharedActivity;
            }
        }

        return null;
    }

    private function isAlone(SharedActivity $sharedActivity, Activity $activity): bool
    {
        return $sharedActivity->activities()->whereKeyNot($activity->id)->doesntExist();
    }

    private function isSimilar(Activity $activity, Activity $candidate): bool
    {
        $title = self::normalizeTitle($activity->title);
        $candidateTitle = self::normalizeTitle($candidate->title);

        if ($title !== '' && $title === $candidateTitle) {
            return true;
        }

        $timezone = config('app.timezone');
        $sameDay = $activity->due_at !== null && $candidate->due_at !== null
            && $activity->due_at->copy()->setTimezone($timezone)->isSameDay($candidate->due_at->copy()->setTimezone($timezone));

        if (! $sameDay) {
            return false;
        }

        if (in_array($activity->type, self::SAME_DAY_TYPES, true)) {
            return true;
        }

        similar_text($title, $candidateTitle, $similarity);

        return $similarity >= self::SAME_DAY_TITLE_SIMILARITY;
    }

    public static function normalizeTitle(string $title): string
    {
        return Str::of($title)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->value();
    }
}
