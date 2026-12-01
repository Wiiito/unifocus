<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MembershipStatus;
use App\Enums\NotificationCategory;
use App\Models\Concerns\HasOauthIdentities;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasOauthIdentities, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'notifications_prompted_at' => 'datetime',
        ];
    }

    /**
     * O estudante quer receber este tipo de notificação no celular? Ligado
     * por padrão: só desliga o que ele desmarcou em Configurações → Notificações.
     */
    public function wantsPushFor(NotificationCategory $category): bool
    {
        return (bool) ($this->notification_preferences[$category->value] ?? true);
    }

    /**
     * @return HasMany<InstitutionMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(InstitutionMember::class);
    }

    /**
     * @return BelongsToMany<Institution, $this>
     */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'institution_members')
            ->using(InstitutionMember::class)
            ->withPivot(['id', 'role', 'status', 'registration_code', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * IDs das instituições com vínculo ativo, memorizados por instância: várias
     * consultas da mesma requisição (catálogo, períodos) dependem deles.
     *
     * @return array<int, int>
     */
    public function activeInstitutionIds(): array
    {
        return once(fn (): array => $this->memberships()
            ->where('status', MembershipStatus::Active)
            ->pluck('institution_id')
            ->all());
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Foguinho. Carregue com with('streak') ao listar várias pessoas.
     *
     * @return HasOne<UserStreak, $this>
     */
    public function streak(): HasOne
    {
        return $this->hasOne(UserStreak::class);
    }

    /**
     * Amigos (amizades aceitas, em qualquer direção). Carregue with('streak')
     * ao listar, para o foguinho de cada um.
     *
     * @return Builder<User>
     */
    public function friends(): Builder
    {
        return static::query()->where(fn (Builder $query) => $query
            ->whereIn('id', Friendship::query()->accepted()->where('requester_id', $this->id)->select('addressee_id'))
            ->orWhereIn('id', Friendship::query()->accepted()->where('addressee_id', $this->id)->select('requester_id')));
    }

    /**
     * Pedidos que a pessoa recebeu e ainda não respondeu.
     *
     * @return HasMany<Friendship, $this>
     */
    public function receivedFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'addressee_id')->pending();
    }

    /**
     * Pedidos que a pessoa enviou e aguardam resposta.
     *
     * @return HasMany<Friendship, $this>
     */
    public function sentFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'requester_id')->pending();
    }

    /**
     * @return HasMany<DailyChallengeProgress, $this>
     */
    public function dailyChallengeProgress(): HasMany
    {
        return $this->hasMany(DailyChallengeProgress::class);
    }

    /**
     * @return HasMany<QuestionAttempt, $this>
     */
    public function questionAttempts(): HasMany
    {
        return $this->hasMany(QuestionAttempt::class);
    }

    /**
     * Navegadores inscritos para receber notificações push.
     *
     * @return HasMany<PushSubscription, $this>
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * Posições capturadas pelo GPS do navegador.
     *
     * @return HasMany<UserLocation, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(UserLocation::class);
    }
}
