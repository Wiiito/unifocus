@props([
    'board',
    'friends',
    'variant' => 'default',
])

{{-- Foguinho do estudante (StreakService) e dos amigos (Friendship). --}}
@php
    $streak = $board->streak;
    $shownFriends = $friends->take(3);
    $hiddenFriends = $friends->count() - $shownFriends->count();
@endphp

@if ($variant === 'learnthru')
    <div class="flex h-full flex-col justify-between rounded-2xl border border-card-border bg-card p-5 shadow-card transition-shadow duration-normal hover:shadow-card-hover">
        <div>
            <div class="mb-4 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span @class([
                        'flex size-10 shrink-0 items-center justify-center rounded-xl border',
                        'border-streak-border bg-streak-bg text-streak' => $board->streakCount() > 0,
                        'border-surface-variant bg-surface-container-low text-outline' => $board->streakCount() === 0,
                    ])>
                        <x-ui.icon name="local_fire_department" filled size="text-2xl" />
                    </span>

                    <div>
                        <h3 class="text-base font-extrabold tracking-tight text-on-surface">{{ __('Streaks') }}</h3>
                        <p class="text-xs text-on-surface-variant">
                            @if ($board->isComplete())
                                {{ __('Desafios de hoje concluídos') }}
                            @elseif ($board->streakCount() > 0)
                                {{ __('Conclua hoje para manter aceso') }}
                            @else
                                {{ __('Conclua hoje para acender') }}
                            @endif
                        </p>
                    </div>
                </div>

                <x-ui.badge :variant="$board->isComplete() ? 'success' : ($board->streakCount() > 0 ? 'streak' : 'neutral')">
                    {{ $board->isComplete() ? __('Garantido') : ($board->streakCount() > 0 ? __('Ativo') : __('Inativo')) }}
                </x-ui.badge>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-surface-variant bg-surface-container-low p-3.5">
                    <span class="text-xs font-semibold text-on-surface-variant">{{ __('Diária') }}</span>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <span class="font-mono text-2xl font-extrabold text-primary">{{ $board->streakCount() }}</span>
                        <span class="text-xs font-semibold text-on-surface-variant">
                            {{ trans_choice('{0} dias|{1} dia|[2,*] dias', $board->streakCount()) }}
                        </span>
                    </div>
                </div>

                <div class="rounded-xl border border-surface-variant bg-surface-container-low p-3.5">
                    <span class="text-xs font-semibold text-on-surface-variant">{{ __('Recorde') }}</span>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <span class="font-mono text-2xl font-extrabold text-on-surface">{{ $streak->longest_count }}</span>
                        <span class="text-xs font-semibold text-on-surface-variant">
                            {{ trans_choice('{0} dias|{1} dia|[2,*] dias', $streak->longest_count) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <a href="{{ route('friends.index') }}"
            class="mt-4 flex items-center justify-between rounded-xl border border-surface-variant bg-surface-bright px-3.5 py-2.5 transition duration-fast hover:border-primary hover:bg-surface-container-low active:scale-[0.99]">
            <div class="flex flex-col">
                <span class="text-xs font-bold text-on-surface">{{ __('Com Amigos') }}</span>
                <span class="text-[0.7rem] text-on-surface-variant">
                    {{ $friends->isEmpty() ? __('Adicione colegas para acompanhar') : trans_choice('{1} :count amigo conectado|[2,*] :count amigos conectados', $friends->count()) }}
                </span>
            </div>

            @if ($friends->isEmpty())
                <span class="inline-flex items-center gap-1 rounded-full bg-primary-fixed px-3 py-1 text-xs font-bold text-on-primary-fixed dark:bg-primary-container dark:text-on-primary-container">
                    <x-ui.icon name="person_add" size="text-base" />
                    {{ __('Adicionar') }}
                </span>
            @else
                <div class="flex items-center">
                    @foreach ($shownFriends as $friend)
                        <x-friends.avatar :user="$friend" class="-ml-2 size-8 border-2 border-card first:ml-0" />
                    @endforeach

                    @if ($hiddenFriends > 0)
                        <div title="{{ trans_choice('{1} Mais :count amigo|[2,*] Mais :count amigos', $hiddenFriends) }}"
                            class="-ml-2 flex size-8 items-center justify-center rounded-full border-2 border-card bg-primary text-xs font-bold text-on-primary">
                            +{{ $hiddenFriends }}
                        </div>
                    @endif
                </div>
            @endif
        </a>
    </div>
@else
    <x-ui.card>
        <div class="mb-md flex items-center justify-between">
            <x-ui.card-title>{{ __('Streaks') }}</x-ui.card-title>
            <x-ui.icon name="local_fire_department" filled size="text-[30px]"
                :class="$board->streakCount() > 0 ? 'text-streak' : 'text-outline'" />
        </div>

        <div class="flex flex-1 flex-col justify-center gap-sm">
            <div class="flex items-center justify-between rounded-md border border-surface-variant bg-surface-bright px-md py-sm
                        transition-transform duration-fast active:scale-[0.98]">
                <span class="flex flex-col">
                    <span class="text-[0.95rem] font-medium text-on-surface">{{ __('Diária') }}</span>
                    <span class="text-xs text-on-surface-variant">
                        @if ($board->isComplete())
                            {{ __('Desafios de hoje concluídos') }}
                        @elseif ($board->streakCount() > 0)
                            {{ __('Conclua os desafios de hoje para manter') }}
                        @else
                            {{ __('Conclua os desafios de hoje para acender') }}
                        @endif
                    </span>
                </span>
                <span class="font-mono text-xl font-extrabold text-primary">
                    {{ trans_choice('{0} 0 dias|{1} :count dia|[2,*] :count dias', $board->streakCount()) }}
                </span>
            </div>

            <div class="flex items-center justify-between rounded-md border border-surface-variant bg-surface-bright px-md py-sm">
                <span class="text-[0.95rem] font-medium text-on-surface">{{ __('Recorde') }}</span>
                <span class="font-mono text-base font-bold text-on-surface-variant">
                    {{ trans_choice('{0} 0 dias|{1} :count dia|[2,*] :count dias', $streak->longest_count) }}
                </span>
            </div>

            <a href="{{ route('friends.index') }}" class="flex items-center justify-between rounded-md border border-surface-variant
                      bg-surface-bright px-md py-sm transition-transform duration-fast active:scale-[0.98]">
                <span class="text-[0.95rem] font-medium text-on-surface">{{ __('Com Amigos') }}</span>

                @if ($friends->isEmpty())
                    <span class="flex items-center gap-1 text-sm font-semibold text-primary">
                        <x-ui.icon name="person_add" size="text-lg" />
                        {{ __('Adicionar') }}
                    </span>
                @else
                    <div class="flex items-center">
                        @foreach ($shownFriends as $friend)
                            <x-friends.avatar :user="$friend" class="-ml-2 size-8 border-2 border-card first:ml-0" />
                        @endforeach

                        @if ($hiddenFriends > 0)
                            <div title="{{ trans_choice('{1} Mais :count amigo|[2,*] Mais :count amigos', $hiddenFriends) }}"
                                class="-ml-2 flex size-8 items-center justify-center rounded-full border-2 border-card bg-surface-variant
                                       text-xs font-bold text-on-surface-variant">+{{ $hiddenFriends }}</div>
                        @endif
                    </div>
                @endif
            </a>
        </div>
    </x-ui.card>
@endif
