@props([
    'board',
    'variant' => 'default',
])

{{--
    Desafios diários. Não há checkbox manual: cada desafio se cumpre sozinho
    a partir do que já está no banco (presença em aula, visita à agenda e
    respostas a questões). Cumprir os três mantém o foguinho aceso.
--}}
@if ($variant === 'learnthru')
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-extrabold tracking-tight text-on-surface lg:text-lg">
                {{ __('Desafios Diários') }}
            </h2>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-glass bg-surface px-3.5 py-1.5 font-mono text-xs font-bold text-primary shadow-sm">
                <span>{{ $board->completedCount() }}/{{ $board->total() }}</span>
                <span class="font-sans font-semibold text-on-surface-variant">{{ __('Completos') }}</span>
            </span>
        </div>

        <div class="overflow-hidden rounded-2xl border border-card-border bg-card shadow-card">
            <div class="hidden grid-cols-[minmax(0,1.5fr)_minmax(0,1.6fr)_110px_130px] items-center gap-4 border-b border-surface-variant bg-surface-container-low px-6 py-3 text-xs font-bold text-on-surface-variant lg:grid">
                <span>{{ __('Desafio') }}</span>
                <span>{{ __('Objetivo') }}</span>
                <span>{{ __('Progresso') }}</span>
                <span class="text-right">{{ __('Status') }}</span>
            </div>

            <div class="divide-y divide-surface-variant">
                @foreach ($board->challenges as $status)
                    @php
                        $challengeUrl = $status->challenge->url();
                        $isAgendaChallenge = $challengeUrl === route('agenda');
                    @endphp

                    <a href="{{ $challengeUrl }}"
                        @if ($isAgendaChallenge) @click.prevent="expand()" @endif
                        class="group grid grid-cols-1 items-center gap-3 px-6 py-3.5 transition duration-fast hover:bg-surface-container-low lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1.6fr)_110px_130px] lg:gap-4">
                        <span class="flex min-w-0 items-center gap-3">
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-xl transition-transform duration-fast group-hover:scale-105',
                                'bg-primary text-on-primary shadow-sm' => $status->isDone(),
                                'bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container' => ! $status->isDone(),
                            ]) aria-hidden="true">
                                <x-ui.icon :name="$status->isDone() ? 'check' : $status->challenge->icon()" size="text-lg" />
                            </span>

                            <span @class([
                                'truncate text-sm font-bold',
                                'text-on-surface-variant line-through' => $status->isDone(),
                                'text-on-surface group-hover:text-primary' => ! $status->isDone(),
                            ])>
                                {{ $status->challenge->label() }}
                            </span>
                        </span>

                        <span class="truncate text-xs text-on-surface-variant">
                            {{ $status->challenge->description() }}
                        </span>

                        <span class="font-mono text-xs font-bold text-on-surface">
                            {{ $status->displayProgress() }} / {{ $status->target() }}
                        </span>

                        <span class="flex items-center gap-2 lg:justify-end">
                            <span @class([
                                'size-2.5 shrink-0 rounded-[4px]',
                                'bg-primary' => $status->isDone(),
                                'bg-streak' => ! $status->isDone(),
                            ]) aria-hidden="true"></span>

                            <span @class([
                                'text-xs font-bold',
                                'text-primary' => $status->isDone(),
                                'text-on-surface-variant' => ! $status->isDone(),
                            ])>
                                {{ $status->isDone() ? __('Concluído') : __('Pendente') }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@else
    <x-ui.card>
        <div class="mb-md flex items-center justify-between gap-sm border-b border-surface-variant pb-sm">
            <x-ui.card-title>{{ __('Desafios Diários') }}</x-ui.card-title>

            <x-ui.badge :variant="$board->isComplete() ? 'success' : 'tertiary'">
                {{ $board->completedCount() }}/{{ $board->total() }} {{ __('Completos') }}
            </x-ui.badge>
        </div>

        <div class="grid grid-cols-1 gap-sm md:grid-cols-3">
            @foreach ($board->challenges as $status)
                <a href="{{ $status->challenge->url() }}" @class([
                    'flex items-center gap-sm rounded-md border px-md py-sm transition duration-fast active:scale-[0.97]',
                    'border-primary bg-primary-container/10' => $status->isDone(),
                    'border-surface-variant bg-surface-bright hover:bg-surface-container-low' => ! $status->isDone(),
                ])>
                    <span @class([
                        'flex size-[26px] shrink-0 items-center justify-center rounded-[6px] border-2',
                        'border-primary bg-primary text-on-primary' => $status->isDone(),
                        'border-outline text-outline' => ! $status->isDone(),
                    ]) aria-hidden="true">
                        <x-ui.icon :name="$status->isDone() ? 'check' : $status->challenge->icon()" size="text-lg" />
                    </span>

                    <span class="flex min-w-0 flex-1 flex-col">
                        <span @class([
                            'text-[0.95rem] font-semibold',
                            'text-on-surface-variant line-through' => $status->isDone(),
                            'text-on-surface' => ! $status->isDone(),
                        ])>{{ $status->challenge->label() }}</span>
                        <span class="truncate text-xs text-on-surface-variant">{{ $status->challenge->description() }}</span>
                    </span>

                    <span class="shrink-0 font-mono text-xs font-bold text-on-surface-variant">
                        {{ $status->displayProgress() }}/{{ $status->target() }}
                    </span>
                </a>
            @endforeach
        </div>
    </x-ui.card>
@endif
