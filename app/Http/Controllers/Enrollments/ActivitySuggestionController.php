<?php

namespace App\Http\Controllers\Enrollments;

use App\Actions\Communities\AdoptSharedActivity;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SharedActivity;
use App\Models\SubjectCommunity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Sugestões de atividades vindas dos colegas da comunidade da matéria: o
 * estudante adiciona à própria turma ou informa que não tem a atividade.
 */
class ActivitySuggestionController extends Controller
{
    public function store(Request $request, Enrollment $enrollment, SharedActivity $sharedActivity, AdoptSharedActivity $adoptSharedActivity): RedirectResponse
    {
        Gate::authorize('update', $enrollment);

        $community = $this->communityOf($enrollment, $sharedActivity);

        abort_if($sharedActivity->activities()->withTrashed()->where('class_group_id', $enrollment->class_group_id)->exists(), 404);

        $source = $sharedActivity->activities()
            ->fromCommunityMembers($community, except: $request->user())
            ->latest('updated_at')
            ->firstOrFail();

        $activity = $adoptSharedActivity->handle($enrollment, $sharedActivity, $source);

        return redirect()->to(route('enrollments.show', $enrollment).'#atividades')
            ->with('flash', __('":title" adicionada às suas atividades.', ['title' => $activity->title]));
    }

    public function dismiss(Request $request, Enrollment $enrollment, SharedActivity $sharedActivity): RedirectResponse
    {
        Gate::authorize('update', $enrollment);

        $this->communityOf($enrollment, $sharedActivity);

        $sharedActivity->dismissedBy()->syncWithoutDetaching([$request->user()->id]);

        return redirect()->to(route('enrollments.show', $enrollment).'#atividades')
            ->with('flash', __('Certo, essa atividade não aparece mais para você.'));
    }

    /**
     * A sugestão precisa ser da comunidade da matrícula; de fora, "não existe".
     */
    private function communityOf(Enrollment $enrollment, SharedActivity $sharedActivity): SubjectCommunity
    {
        $community = SubjectCommunity::forEnrollment($enrollment);

        abort_if($community === null || $sharedActivity->subject_community_id !== $community->id, 404);

        return $community;
    }
}
