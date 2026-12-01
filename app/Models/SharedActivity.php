<?php

namespace App\Models;

use Database\Factories\SharedActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Atividades parecidas que estudantes diferentes da mesma comunidade
 * cadastraram. Quem ainda não tem a atividade a recebe como sugestão; quem
 * tem conversa sobre ela nos comentários. Mantida pela LinkSharedActivity.
 */
#[Fillable(['subject_community_id'])]
class SharedActivity extends Model
{
    /** @use HasFactory<SharedActivityFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<SubjectCommunity, $this>
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(SubjectCommunity::class, 'subject_community_id');
    }

    /**
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * @return HasMany<CommunityComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(CommunityComment::class);
    }

    /**
     * Estudantes que disseram não ter esta atividade.
     *
     * @return BelongsToMany<User, $this>
     */
    public function dismissedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shared_activity_dismissals')->withTimestamps();
    }
}
