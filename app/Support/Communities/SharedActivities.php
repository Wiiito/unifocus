<?php

namespace App\Support\Communities;

use App\Models\Activity;
use App\Models\CommunityComment;
use App\Models\Enrollment;
use App\Models\SharedActivity;
use App\Models\SubjectCommunity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Leituras das atividades compartilhadas na comunidade da matéria, sempre do
 * ponto de vista de uma matrícula: só contam colegas que ainda fazem parte da
 * comunidade (Activity::fromCommunityMembers).
 */
class SharedActivities
{
    /**
     * Sugestões: atividades dos colegas que o estudante não tem (nem apagou)
     * e que não dispensou.
     *
     * @return Collection<int, ActivitySuggestion>
     */
    public function suggestionsFor(Enrollment $enrollment, SubjectCommunity $community): Collection
    {
        $user = $enrollment->user;
        $classmateActivities = fn ($query) => $query->fromCommunityMembers($community, except: $user);

        return SharedActivity::query()
            ->whereBelongsTo($community, 'community')
            ->whereDoesntHave('activities', fn (Builder $query) => $query->withTrashed()->where('class_group_id', $enrollment->class_group_id))
            ->whereDoesntHave('dismissedBy', fn (Builder $query) => $query->whereKey($user->id))
            ->whereHas('activities', $classmateActivities)
            ->with(['activities' => fn ($query) => $classmateActivities($query)->latest('updated_at')])
            ->withCount('comments')
            ->get()
            ->map(fn (SharedActivity $sharedActivity) => new ActivitySuggestion(
                sharedActivity: $sharedActivity,
                activity: $sharedActivity->activities->first(),
                classmatesCount: $sharedActivity->activities->pluck('created_by_user_id')->unique()->count(),
                commentsCount: $sharedActivity->comments_count,
            ))
            ->sortBy(fn (ActivitySuggestion $suggestion): string => $suggestion->activity->due_at?->toIso8601String() ?? '9999')
            ->values();
    }

    /**
     * Quantos colegas têm cada atividade compartilhada.
     *
     * @param  iterable<int>  $sharedActivityIds
     * @return Collection<int, int> shared_activity_id => colegas
     */
    public function classmatesCount(Enrollment $enrollment, SubjectCommunity $community, iterable $sharedActivityIds): Collection
    {
        return Activity::query()
            ->whereIn('shared_activity_id', collect($sharedActivityIds)->filter()->unique())
            ->fromCommunityMembers($community, except: $enrollment->user)
            ->selectRaw('shared_activity_id, count(distinct created_by_user_id) as classmates')
            ->groupBy('shared_activity_id')
            ->pluck('classmates', 'shared_activity_id')
            ->map(fn ($count): int => (int) $count);
    }

    /**
     * @param  iterable<int>  $sharedActivityIds
     * @return Collection<int, int> shared_activity_id => comentários
     */
    public function commentsCount(iterable $sharedActivityIds): Collection
    {
        return CommunityComment::query()
            ->whereIn('shared_activity_id', collect($sharedActivityIds)->filter()->unique())
            ->selectRaw('shared_activity_id, count(*) as total')
            ->groupBy('shared_activity_id')
            ->pluck('total', 'shared_activity_id')
            ->map(fn ($count): int => (int) $count);
    }

    /**
     * A atividade tem conversa quando ao menos um colega também a cadastrou
     * e o grupo é da comunidade desta matrícula.
     */
    public function hasDiscussion(Enrollment $enrollment, ?SubjectCommunity $community, Activity $activity): bool
    {
        if ($community === null || $activity->shared_activity_id === null) {
            return false;
        }

        if ($activity->sharedActivity?->subject_community_id !== $community->id) {
            return false;
        }

        return $this->classmatesCount($enrollment, $community, [$activity->shared_activity_id])->get($activity->shared_activity_id, 0) > 0;
    }
}
