@props([
    'comments',
    'action',
    'placeholder' => __('Escreva um comentário...'),
    'emptyTitle' => __('Nenhum comentário ainda'),
    'emptyDescription' => null,
    'newestFirst' => false,
])

{{-- Lista de comentários da comunidade + formulário. No mural o formulário vem antes (mais recentes primeiro); na atividade, depois (ordem de conversa). --}}
<div {{ $attributes->class(['flex flex-col gap-md']) }}>
    @if ($newestFirst)
        <x-community.comment-form :action="$action" :placeholder="$placeholder" />
    @endif

    @if ($comments->isEmpty())
        <x-ui.empty-state icon="forum" :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <ul class="flex flex-col gap-sm">
            @foreach ($comments as $comment)
                <li class="flex gap-sm">
                    <x-friends.avatar :user="$comment->user" class="size-9" />

                    <div class="min-w-0 flex-1 rounded-md border border-surface-variant bg-surface-bright px-md py-sm">
                        <div class="flex items-baseline justify-between gap-sm">
                            <span class="truncate text-sm font-semibold text-on-surface">
                                {{ $comment->user->name }}
                                @if ($comment->user_id === auth()->id())
                                    <span class="font-normal text-on-surface-variant">({{ __('você') }})</span>
                                @endif
                            </span>
                            <time class="shrink-0 text-xs text-on-surface-variant" datetime="{{ $comment->created_at->toIso8601String() }}"
                                title="{{ $comment->created_at->translatedFormat('d/m/Y H:i') }}">
                                {{ $comment->created_at->diffForHumans() }}
                            </time>
                        </div>

                        <p class="mt-1 whitespace-pre-line break-words text-sm text-on-surface">{{ $comment->body }}</p>

                        @if ($comment->user_id === auth()->id())
                            <form method="POST" action="{{ route('community-comments.destroy', $comment) }}" class="mt-1 text-right"
                                onsubmit="return confirm(@js(__('Apagar este comentário?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-on-surface-variant hover:text-error">{{ __('Apagar') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @unless ($newestFirst)
        <x-community.comment-form :action="$action" :placeholder="$placeholder" />
    @endunless
</div>
