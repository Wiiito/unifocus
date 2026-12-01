<?php

namespace App\Models;

use Database\Factories\CommunityCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Comentário de um estudante na comunidade da matéria: no mural (sem
 * atividade) ou na conversa de uma atividade compartilhada.
 */
#[Fillable(['subject_community_id', 'shared_activity_id', 'user_id', 'body'])]
class CommunityComment extends Model
{
    /** @use HasFactory<CommunityCommentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<SubjectCommunity, $this>
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(SubjectCommunity::class, 'subject_community_id');
    }

    /**
     * @return BelongsTo<SharedActivity, $this>
     */
    public function sharedActivity(): BelongsTo
    {
        return $this->belongsTo(SharedActivity::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
