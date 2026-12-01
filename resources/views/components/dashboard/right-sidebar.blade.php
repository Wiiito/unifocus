@props([
    'calendar',
    'upcoming',
])

@php
    $user = auth()->user();
    $today = today();
    $userAvatar = $user?->avatar_url;
@endphp

{{--
    Coluna Direita da Home Desktop (estilo Learnthru):
    1) Foto de perfil + nome + botão Perfil
    2) Calendário mensal interativo + ícone de expansão para a página completa de Agenda
    3) Próximas (estilo Reminders)
--}}
<aside aria-label="{{ __('Perfil e Calendário') }}"
    class="flex w-full shrink-0 flex-col gap-6 bg-surface p-6 transition-colors duration-normal md:w-[308px] xl:w-[336px]">

    {{-- 1. Perfil em Destaque --}}
    <div class="flex flex-col items-center pt-1 text-center">
        <a href="{{ route('profile.edit') }}"
            aria-label="{{ __('Editar perfil de :name', ['name' => $user?->name]) }}"
            class="group relative flex size-24 items-center justify-center rounded-full bg-primary-fixed p-1.5 shadow-sm transition-transform duration-normal ease-bounce hover:scale-105 dark:bg-primary-container">
            @if ($userAvatar)
                <img src="{{ $userAvatar }}"
                    alt="{{ $user?->name }}"
                    referrerpolicy="no-referrer"
                    class="size-full rounded-full object-cover shadow-inner" />
            @else
                <span class="flex size-full items-center justify-center rounded-full bg-gradient-to-br from-primary-container to-primary text-3xl font-extrabold text-on-primary">
                    {{ str($user?->name ?? 'U')->substr(0, 1)->upper() }}
                </span>
            @endif
        </a>

        <h2 class="mt-3 max-w-full truncate text-base font-extrabold tracking-tight text-on-surface" title="{{ $user?->name }}">
            {{ $user?->name }}
        </h2>
        <span class="text-xs font-medium text-on-surface-variant">
            {{ __('Estudante') }}
        </span>

        <a href="{{ route('profile.edit') }}"
            class="mt-3 inline-flex items-center justify-center rounded-full bg-primary px-6 py-1.5 text-xs font-bold text-on-primary shadow-sm transition duration-fast hover:bg-primary-hover active:scale-95">
            {{ __('Perfil') }}
        </a>
    </div>

    {{-- 2. Calendário Mensal Compacto + Botão de Expansão --}}
    <div x-data="miniAgendaCalendar({
            initialYear: {{ (int) $today->format('Y') }},
            initialMonth: {{ (int) $today->format('n') - 1 }},
            today: @js($today->format('Y-m-d')),
            activities: @js(collect($calendar['activities'])->values()->all()),
            lessons: @js(collect($calendar['lessons'])->values()->all()),
            events: @js(collect($calendar['events'])->values()->all()),
        })"
        class="rounded-2xl border border-surface-variant bg-surface-bright p-4">

        {{-- Cabeçalho: < Mês Ano > + Botão Expandir Agenda --}}
        <div class="mb-3 flex items-center justify-between gap-1.5">
            <div class="flex items-center gap-1">
                <button type="button" @click="prevMonth()" aria-label="{{ __('Mês anterior') }}"
                    class="flex size-7 items-center justify-center rounded-lg border border-surface-variant bg-surface text-on-surface-variant transition duration-fast hover:border-primary hover:text-primary active:scale-90">
                    <x-ui.icon name="chevron_left" size="text-base" />
                </button>

                <button type="button" @click="nextMonth()" aria-label="{{ __('Próximo mês') }}"
                    class="flex size-7 items-center justify-center rounded-lg border border-surface-variant bg-surface text-on-surface-variant transition duration-fast hover:border-primary hover:text-primary active:scale-90">
                    <x-ui.icon name="chevron_right" size="text-base" />
                </button>
            </div>

            <span class="truncate text-xs font-extrabold tracking-tight text-on-surface"
                x-text="months[month] + ' ' + year"></span>

            {{-- Ícone de Expansão para completar o site com a página de Agendas --}}
            <button type="button" @click="expand()"
                title="{{ __('Expandir página completa de Agenda') }}"
                aria-label="{{ __('Expandir página completa de Agenda') }}"
                class="group flex size-8 shrink-0 items-center justify-center rounded-xl bg-primary-fixed text-primary shadow-sm transition-all duration-normal ease-bounce hover:scale-110 hover:bg-primary hover:text-on-primary active:scale-95 dark:bg-primary-container dark:text-on-primary-container dark:hover:bg-primary dark:hover:text-on-primary">
                <x-ui.icon name="open_in_full" size="text-base" class="transition-transform duration-normal group-hover:scale-110" />
            </button>
        </div>

        {{-- Dias da semana --}}
        <div class="mb-1.5 grid grid-cols-7 text-center">
            <template x-for="dayName in weekdays" :key="dayName">
                <span class="py-1 text-[0.65rem] font-bold text-on-surface-variant" x-text="dayName"></span>
            </template>
        </div>

        {{-- Grade de dias estilo Learnthru --}}
        <div class="grid grid-cols-7 gap-y-1 text-center">
            <template x-for="cell in cells" :key="cell.iso">
                <button type="button" @click="selectDay(cell)"
                    :aria-label="cell.iso + (cell.count ? ' (' + cell.count + ')' : '')"
                    class="flex items-center justify-center py-0.5">
                    <span :class="[
                        'relative flex size-8 flex-col items-center justify-center rounded-xl text-xs font-semibold transition duration-fast',
                        !cell.inMonth && !cell.hasOverdue && !cell.hasExam && !cell.hasDelivery && !cell.hasEvent
                            ? 'text-outline opacity-50'
                            : '',
                        cell.hasOverdue
                            ? 'bg-error text-on-error font-bold shadow-sm'
                            : (cell.hasExam
                                ? 'bg-streak text-white font-bold shadow-sm'
                                : (cell.hasDelivery
                                    ? 'bg-primary text-on-primary font-bold shadow-sm'
                                    : (cell.hasEvent || cell.hasLesson
                                        ? 'bg-primary-fixed text-on-primary-fixed font-bold dark:bg-primary-container dark:text-on-primary-container'
                                        : (cell.inMonth
                                            ? 'text-on-surface hover:bg-surface-container'
                                            : 'hover:bg-surface-container')))),
                        cell.isToday && !cell.hasOverdue && !cell.hasExam && !cell.hasDelivery
                            ? 'ring-2 ring-primary font-extrabold text-primary'
                            : '',
                        selectedDate === cell.iso ? 'ring-2 ring-on-surface dark:ring-white' : '',
                    ]">
                        <span x-text="cell.day"></span>
                    </span>
                </button>
            </template>
        </div>

        {{-- Resumo rápido do dia clicado + convite para expandir --}}
        <template x-if="selectedDate && selectedItems.length > 0">
            <div class="mt-3 rounded-xl border border-surface-variant bg-surface p-2.5 text-xs">
                <div class="mb-1.5 flex items-center justify-between">
                    <span class="font-mono text-[0.68rem] font-bold text-primary" x-text="selectedDateFormatted"></span>
                    <button type="button" @click="expand()" class="text-[0.68rem] font-bold text-primary hover:underline">
                        {{ __('Abrir agenda') }} →
                    </button>
                </div>

                <template x-for="item in selectedItems.slice(0, 2)" :key="item.kind + '-' + item.id">
                    <p class="truncate py-0.5 text-[0.72rem] font-semibold text-on-surface" x-text="'• ' + item.title"></p>
                </template>
            </div>
        </template>
    </div>

    {{-- 3. Próximas (Estilo Reminders do Learnthru) --}}
    <x-dashboard.upcoming :items="$upcoming" :expandable="true" />
</aside>
