{{-- Atividades que colegas da mesma instituição cadastraram nesta matéria e o estudante ainda não. --}}
@if ($suggestions->isNotEmpty())
    <section class="mt-md rounded-md border border-dashed border-primary/40 bg-primary/5 p-md" aria-labelledby="sugestoes-titulo">
        <h3 id="sugestoes-titulo" class="flex items-center gap-2 font-semibold text-on-surface">
            <x-ui.icon name="group" size="text-xl" class="text-primary" />
            {{ trans_choice('Seus colegas cadastraram :count atividade que você não tem|Seus colegas cadastraram :count atividades que você não tem', $suggestions->count()) }}
        </h3>
        <p class="mb-sm text-xs text-on-surface-variant">
            {{ __('Adicione as que também valem para você ou avise que não tem; a sugestão some só para você.') }}
        </p>

        <ul class="flex flex-col gap-sm">
            @foreach ($suggestions as $suggestion)
                @php($suggested = $suggestion->activity)

                <li class="flex flex-col gap-sm rounded-md border border-surface-variant bg-surface-bright px-md py-sm sm:flex-row sm:items-center sm:justify-between">
                    <span class="flex min-w-0 items-center gap-sm">
                        <x-ui.icon :name="$suggested->type->icon()" size="text-xl" class="text-outline" />
                        <span class="flex min-w-0 flex-col">
                            <span class="truncate font-semibold text-on-surface">{{ $suggested->title }}</span>
                            <span class="text-xs text-on-surface-variant">
                                {{ $suggested->type->label() }}
                                @if ($suggested->due_at)
                                    · {{ $suggested->due_at->translatedFormat('d/m H:i') }}
                                @endif
                                @if ($suggested->isGraded())
                                    · {{ __(':points pts', ['points' => \Illuminate\Support\Number::format($suggested->max_points, maxPrecision: 2)]) }}
                                @endif
                                · {{ trans_choice(':count colega|:count colegas', $suggestion->classmatesCount) }}
                                @if ($suggestion->commentsCount > 0)
                                    · {{ trans_choice(':count comentário|:count comentários', $suggestion->commentsCount) }}
                                @endif
                            </span>
                        </span>
                    </span>

                    <span class="flex shrink-0 items-center justify-end gap-2">
                        <form method="POST" action="{{ route('enrollments.suggestions.dismiss', [$enrollment, $suggestion->sharedActivity]) }}">
                            @csrf
                            <x-ui.button variant="secondary" class="!px-4 !py-1.5">{{ __('Não tenho') }}</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('enrollments.suggestions.store', [$enrollment, $suggestion->sharedActivity]) }}">
                            @csrf
                            <x-ui.button class="!px-4 !py-1.5">
                                <x-ui.icon name="add" size="text-lg" />
                                {{ __('Adicionar') }}
                            </x-ui.button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
