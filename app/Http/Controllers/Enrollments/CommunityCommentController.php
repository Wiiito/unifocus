<?php

namespace App\Http\Controllers\Enrollments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollments\CommunityCommentRequest;
use App\Models\Activity;
use App\Models\CommunityComment;
use App\Models\Enrollment;
use App\Models\SubjectCommunity;
use App\Support\Communities\SharedActivities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Comentários da comunidade da matéria: o mural (estudantes da mesma
 * instituição na mesma matéria) e a conversa das atividades que mais de um
 * estudante cadastrou. Só entra quem chega pela própria matrícula.
 */
class CommunityCommentController extends Controller
{
    public function store(CommunityCommentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $community = SubjectCommunity::forEnrollment($enrollment);

        abort_if($community === null, 404);

        $community->boardComments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return redirect()->to(route('enrollments.show', $enrollment).'#mural')->with('flash', __('Comentário publicado.'));
    }

    public function storeForActivity(CommunityCommentRequest $request, Enrollment $enrollment, Activity $activity, SharedActivities $sharedActivities): RedirectResponse
    {
        $community = SubjectCommunity::forEnrollment($enrollment);

        abort_unless($sharedActivities->hasDiscussion($enrollment, $community, $activity), 404);

        $activity->sharedActivity->comments()->create([
            'subject_community_id' => $community->id,
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return redirect()->to(route('enrollments.activities.edit', [$enrollment, $activity]).'#comentarios')
            ->with('flash', __('Comentário publicado.'));
    }

    /**
     * Cada estudante apaga só os próprios comentários.
     */
    public function destroy(Request $request, CommunityComment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 404);

        $comment->delete();

        return back()->with('flash', __('Comentário apagado.'));
    }
}
