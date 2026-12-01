<x-app-layout>

    {{-- =========================================================================
         1. VERSÃO DESKTOP (>= md): LAYOUT 3 COLUNAS LEARNTHRU + EXPANSÃO DA AGENDA
         ========================================================================= --}}
    @php
        $desktopUser = auth()->user();
        $firstName = str($desktopUser?->name ?? __('Estudante'))->before(' ');
        $pendingChallenges = max(0, $dailyBoard->total() - $dailyBoard->completedCount());
    @endphp

    <div class="relative hidden min-h-screen w-full overflow-x-hidden md:flex"
        x-data="desktopHomeAgenda({
            dashboardUrl: @js(route('dashboard')),
            agendaUrl: @js(route('agenda')),
            recordViewUrl: @js(route('agenda.record-view')),
            csrfToken: @js(csrf_token()),
        })"
        @keydown.escape.window="if (expanded) collapse()">

        {{-- VISÃO PADRÃO: Coluna Central + Coluna Direita (Perfil, Calendário e Próximas) --}}
        <div x-show="! expanded"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="flex min-h-screen w-full min-w-0 flex-1">

            {{-- COLUNA CENTRAL --}}
            <div class="desktop-canvas flex min-w-0 flex-1 flex-col gap-6 px-6 py-6 lg:px-8">
                {{-- Barra Superior Integrada (sem perfil, pois o perfil está na coluna direita) --}}
                @include('layouts.partials.desktop-topbar', ['hideProfile' => true])

                <x-ui.flash />

                {{-- Banner Hero de Boas-Vindas (inspirado em "Welcome back, Stella Walton!") --}}
                <section aria-label="{{ __('Boas-vindas') }}"
                    class="relative flex items-center justify-between gap-6 overflow-hidden rounded-2xl border border-card-border bg-card px-7 py-6 shadow-card">
                    <div class="relative z-10 flex max-w-lg flex-col items-start">
                        <h1 class="text-2xl font-extrabold tracking-tight text-on-surface lg:text-[1.65rem]">
                            {{ __('Bem-vindo(a) de volta, :name!', ['name' => $firstName]) }}
                        </h1>

                        <p class="mt-2 text-sm leading-relaxed text-on-surface-variant">
                            @if ($dailyBoard->isComplete())
                                {{ __('Todos os seus desafios diários estão concluídos hoje! Continue treinando com questões das suas matérias para fixar o conteúdo.') }}
                            @else
                                {{ __('Você tem :challenges desafio(s) diário(s) pendente(s) hoje e :subjects matéria(s) em andamento. Mantenha seu ritmo de estudos em dia!', [
                                    'challenges' => $pendingChallenges,
                                    'subjects' => $enrollments->count(),
                                ]) }}
                            @endif
                        </p>

                        <a href="{{ route('practice.show') }}"
                            class="mt-5 inline-flex items-center gap-2 rounded-full bg-secondary px-6 py-2.5 text-sm font-bold text-on-secondary shadow-[0_8px_20px_rgba(43,91,181,0.28)] transition-all duration-normal ease-bounce hover:-translate-y-0.5 hover:bg-primary hover:shadow-[0_12px_24px_rgba(0,97,164,0.34)] active:scale-95">
                            <x-ui.icon name="psychology" filled size="text-lg" />
                            <span>{{ __('Praticar') }}</span>
                        </a>
                    </div>

                    {{-- Ilustração Isométrica Acadêmica (100% na paleta azul oficial do UniFocus) --}}
                    <div class="pointer-events-none relative hidden h-40 w-56 shrink-0 items-center justify-center lg:flex" aria-hidden="true">
                        <svg viewBox="0 0 240 176" class="size-full drop-shadow-sm">
                            <defs>
                                <linearGradient id="unifocusHeroBook1" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="var(--primary)" />
                                    <stop offset="100%" stop-color="var(--primary-hover)" />
                                </linearGradient>
                                <linearGradient id="unifocusHeroBook2" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="var(--secondary-container)" />
                                    <stop offset="100%" stop-color="var(--secondary)" />
                                </linearGradient>
                                <linearGradient id="unifocusHeroTablet" x1="0%" y1="100%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="var(--primary-fixed)" />
                                    <stop offset="100%" stop-color="var(--surface)" />
                                </linearGradient>
                            </defs>

                            {{-- Sombra suave de base --}}
                            <ellipse cx="124" cy="148" rx="78" ry="16" fill="var(--primary)" opacity="0.10" />

                            {{-- Livro Inferior (Azul Primário) --}}
                            <path d="M40 116 L122 76 L204 116 L122 156 Z" fill="url(#unifocusHeroBook1)" />
                            <path d="M40 116 L122 156 L122 166 L40 126 Z" fill="var(--primary-hover)" />
                            <path d="M204 116 L122 156 L122 166 L204 126 Z" fill="var(--primary-fixed)" opacity="0.92" />

                            {{-- Livro Intermediário (Azul Secundário) --}}
                            <path d="M52 92 L126 56 L198 92 L124 128 Z" fill="url(#unifocusHeroBook2)" />
                            <path d="M52 92 L124 128 L124 137 L52 101 Z" fill="var(--secondary)" />
                            <path d="M198 92 L124 128 L124 137 L198 101 Z" fill="var(--secondary-fixed)" opacity="0.95" />

                            {{-- Card / Tablet Superior de Estudos --}}
                            <path d="M74 62 L134 32 L188 58 L128 88 Z" fill="url(#unifocusHeroTablet)" stroke="var(--primary-container)" stroke-width="2" />
                            <circle cx="114" cy="60" r="4" fill="var(--primary)" />
                            <circle cx="126" cy="54" r="4" fill="var(--secondary)" />
                            <circle cx="138" cy="48" r="4" fill="var(--tertiary)" />
                            <line x1="106" y1="68" x2="146" y2="48" stroke="var(--primary)" stroke-width="2.5" stroke-linecap="round" opacity="0.55" />
                            <line x1="114" y1="74" x2="154" y2="54" stroke="var(--secondary)" stroke-width="2.5" stroke-linecap="round" opacity="0.45" />
                        </svg>
                    </div>
                </section>

                {{-- Aba 1: Resumo de Notas (Cards em gradiente estilo "Classes" do Learnthru) --}}
                <x-dashboard.grades :enrollments="$enrollments" />

                {{-- Abas 2 e 3: Streaks + Revisão Diária (Flashcard 3D) --}}
                <section class="grid grid-cols-1 gap-5 xl:grid-cols-2" aria-label="{{ __('Streaks e Revisão Diária') }}">
                    <x-dashboard.streaks :board="$dailyBoard" :friends="$friends" variant="learnthru" />
                    <x-dashboard.flashcard :deck="$deck" variant="learnthru" />
                </section>

                {{-- Aba 4: Desafios Diários (Lista/Tabela estilo "Lessons" do Learnthru) --}}
                <section id="desafios" class="scroll-mt-8" aria-label="{{ __('Desafios Diários') }}">
                    <x-dashboard.challenges :board="$dailyBoard" variant="learnthru" />
                </section>
            </div>

            {{-- COLUNA DIREITA: Perfil + Calendário Expansível + Próximas (Aba 5) --}}
            <x-dashboard.right-sidebar :calendar="$calendar" :upcoming="$upcoming" />
        </div>

        {{-- VISÃO EXPANDIDA: Página Completa de Agenda completando o site da direita para a esquerda --}}
        <div x-show="expanded" x-cloak
            x-transition:enter="agenda-expand-enter"
            x-transition:enter-start="agenda-expand-start"
            x-transition:enter-end="agenda-expand-end"
            x-transition:leave="agenda-expand-leave"
            x-transition:leave-start="agenda-expand-end"
            x-transition:leave-end="agenda-expand-start"
            class="desktop-canvas flex min-h-screen w-full min-w-0 flex-1 flex-col px-7 py-6 lg:px-10">

            <div class="mx-auto flex w-full max-w-[1160px] flex-col gap-6">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex-1">
                        @include('layouts.partials.desktop-topbar', ['hideProfile' => false])
                    </div>
                </div>

                {{-- Barra de retorno suave recolhendo de volta para o calendário lateral --}}
                <div class="flex items-center justify-between rounded-2xl border border-glass bg-surface px-5 py-3 shadow-sm">
                    <div class="flex items-center gap-2.5 text-sm font-bold text-on-surface">
                        <span class="flex size-8 items-center justify-center rounded-xl bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container">
                            <x-ui.icon name="calendar_month" size="text-lg" />
                        </span>
                        <span>{{ __('Visualização Completa da Agenda') }}</span>
                    </div>

                    <button type="button" @click="collapse()"
                        class="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-1.5 text-xs font-bold text-on-primary shadow-sm transition duration-fast hover:bg-primary-hover active:scale-95">
                        <x-ui.icon name="close_fullscreen" size="text-base" />
                        <span>{{ __('Recolher para o Painel') }}</span>
                    </button>
                </div>

                <x-academic.general-agenda :calendar="$calendar" :days-ahead="30" />
            </div>
        </div>
    </div>


    {{-- =========================================================================
         2. VERSÃO MOBILE (< md): HOME PAGE COM BANNER E SHEET ARREDONDADO (INTACTA)
         ========================================================================= --}}
    <div class="flex md:hidden min-h-screen flex-col justify-between">

        {{-- BANNER SUPERIOR DECORATIVO --}}
        <div class="relative w-full overflow-hidden bg-gradient-to-b from-primary to-secondary pt-safe pb-16 text-on-primary">
            {{-- Formas Orgânicas Decorativas --}}
            <div class="pointer-events-none absolute -right-12 -top-12 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -left-16 bottom-0 h-48 w-48 rounded-full bg-primary-container/20 blur-xl"></div>

            @php
                $currentUser = auth()->user();
                $userAvatar = $currentUser?->avatar_url
                    ?? 'https://ui-avatars.com/api/?name='.urlencode($currentUser?->name ?? 'U').'&background=ffffff&color=0061a4&size=256&bold=true';
            @endphp

            {{-- Topbar da Home Mobile --}}
            <header class="relative mx-auto flex w-full max-w-4xl items-center justify-between px-gutter pt-4">
                {{-- Configurações da conta (mesmas opções da engrenagem das demais páginas) --}}
                <x-dropdown align="left" width="48">
                    <x-slot name="trigger">
                        <button type="button"
                           title="{{ __('Configurações') }}"
                           aria-label="{{ __('Configurações') }}"
                           class="flex size-11 items-center justify-center rounded-full bg-white/15 text-white shadow-sm backdrop-blur-md transition-all duration-normal ease-bounce hover:scale-110 hover:rotate-45 hover:bg-white/25 hover:shadow-lg active:scale-90 dark:bg-slate-900/20 dark:text-slate-900 dark:hover:bg-slate-900/30">
                            <x-ui.icon name="settings" size="text-2xl" />
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Perfil') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('notification-settings.edit')">{{ __('Notificações') }}</x-dropdown-link>

                        <x-dropdown-link href="#" x-data x-show="$store.pwa.canInstall" x-cloak
                            @click.prevent="$store.pwa.install()">{{ __('Instalar o app') }}</x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Sair') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>

                <div class="flex items-center gap-2">
                    <x-application-logo class="w-8 drop-shadow-sm" />
                    <span class="text-xl font-extrabold tracking-tight text-white dark:text-slate-900">UniFocus</span>
                </div>

                <button type="button" x-data @click="$store.theme.toggle()"
                    :aria-label="$store.theme.isDark ? '{{ __('Ativar tema claro') }}' : '{{ __('Ativar tema escuro') }}'"
                    :title="$store.theme.isDark ? '{{ __('Tema claro') }}' : '{{ __('Tema escuro') }}'"
                    class="flex size-11 items-center justify-center rounded-full bg-white/15 text-white shadow-sm backdrop-blur-md transition-all duration-normal ease-bounce hover:scale-110 hover:rotate-12 hover:bg-white/25 hover:shadow-lg active:scale-90 dark:bg-slate-900/20 dark:text-slate-900 dark:hover:bg-slate-900/30">
                    <x-ui.icon name="dark_mode" x-show="! $store.theme.isDark" />
                    <x-ui.icon name="light_mode" x-show="$store.theme.isDark" x-cloak />
                </button>
            </header>

            {{-- Imagem de Perfil do Usuário em Destaque Central --}}
            <div class="relative mx-auto mt-4 flex max-w-sm flex-col items-center justify-center px-gutter text-center">
                <a href="{{ route('profile.edit') }}"
                   title="{{ __('Ir para o perfil') }}"
                   aria-label="{{ __('Ir para o perfil de :name', ['name' => $currentUser?->name]) }}"
                   class="relative flex items-center justify-center group cursor-pointer">
                    <div class="relative flex size-28 items-center justify-center overflow-hidden rounded-xl border-2 border-white/30 bg-white/15 p-1.5 shadow-inner backdrop-blur-md transition-all duration-normal ease-bounce group-hover:scale-105 group-hover:border-white/60 group-hover:bg-white/25 dark:border-slate-900/20 dark:bg-slate-900/15 dark:group-hover:border-slate-900/40 dark:group-hover:bg-slate-900/25">
                        <img src="{{ $userAvatar }}"
                             alt="{{ $currentUser?->name }}"
                             referrerpolicy="no-referrer"
                             class="size-full rounded-lg object-cover shadow-md transition-transform duration-normal group-hover:scale-105" />
                    </div>
                    <div class="absolute -bottom-2 -right-2 flex size-10 items-center justify-center rounded-full bg-streak shadow-lg transition-transform duration-normal ease-bounce group-hover:scale-110 group-hover:rotate-12">
                        <x-ui.icon name="local_fire_department" filled size="text-2xl" class="text-white animate-flame-pulse" />
                    </div>
                </a>

                <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-white backdrop-blur-sm transition-transform duration-normal hover:scale-105 dark:bg-slate-900/20 dark:text-slate-900">
                    <span class="size-2 rounded-full bg-streak animate-pulse"></span>
                    {{ __('Sua vida universitária em foco') }}
                </span>
            </div>
        </div>

        {{-- SHEET CARD PRINCIPAL (BORDAS SUPERIORES ARREDONDADAS rounded-t-[32px]) --}}
        <div class="relative -mt-8 flex-1 rounded-t-[32px] border-t border-card-border bg-card px-gutter pt-6 pb-28 shadow-card transition-colors duration-normal">
            <div class="mx-auto flex w-full max-w-xl flex-col gap-6">

                {{-- SEÇÃO 1: DISCIPLINAS (SUBJECTS) --}}
                <section class="flex flex-col gap-3" aria-label="{{ __('Suas Disciplinas') }}">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-primary dark:text-white">
                                {{ __('Disciplinas') }}
                            </h2>
                            <p class="text-xs text-on-surface-variant">
                                {{ __('Exploração e recomendações do período') }}
                            </p>
                        </div>

                        <a href="{{ route('enrollments.index') }}"
                           class="inline-flex items-center gap-1 text-xs font-bold text-primary transition-all duration-fast hover:translate-x-1 hover:underline">
                            {{ __('Ver todas') }} →
                        </a>
                    </div>

                    @if ($enrollments->isEmpty())
                        <x-ui.empty-state icon="menu_book" :title="__('Nenhuma matéria em andamento')"
                            :description="__('Adicione suas matérias para acompanhar notas e faltas.')">
                            <x-ui.button :href="route('enrollments.create')">{{ __('Adicionar matéria') }}</x-ui.button>
                        </x-ui.empty-state>
                    @else
                        @php
                            $cardGradients = [
                                'bg-gradient-to-br from-primary to-primary-hover text-on-primary',
                                'bg-gradient-to-br from-secondary to-secondary-container text-on-secondary',
                                'bg-gradient-to-br from-tertiary to-tertiary-container text-on-tertiary',
                                'bg-gradient-to-br from-primary-container to-primary text-on-primary',
                            ];
                            $cardIcons = ['code', 'database', 'terminal', 'memory'];
                        @endphp
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ($enrollments->take(4) as $enrollment)
                                @php
                                    $subject = $enrollment->subject();
                                    $gradientClass = $cardGradients[$loop->index % count($cardGradients)];
                                    $iconName = $cardIcons[$loop->index % count($cardIcons)];
                                @endphp
                                <a href="{{ route('enrollments.show', $enrollment) }}"
                                   class="group relative flex flex-col justify-between overflow-hidden rounded-xl {{ $gradientClass }} p-4 shadow-md transition-all duration-normal ease-bounce hover:-translate-y-1 hover:shadow-xl hover:scale-[1.02] active:scale-95">
                                    <div class="flex items-center justify-between">
                                        <span class="flex size-9 items-center justify-center rounded-full bg-white/20 text-sm font-bold backdrop-blur-sm transition-transform duration-normal group-hover:scale-110 group-hover:rotate-6">
                                            <x-ui.icon :name="$iconName" size="text-lg" />
                                        </span>
                                        <x-ui.icon name="more_vert" size="text-lg" class=" opacity-60 transition-opacity group-hover:opacity-100" />
                                    </div>

                                    <div class="mt-6">
                                        <span class="text-[0.65rem] font-semibold uppercase tracking-wider opacity-80">
                                            {{ $subject->code }}
                                        </span>
                                        <h3 class="text-sm font-bold leading-tight line-clamp-1">
                                            {{ $subject->name }}
                                        </h3>

                                        @if ($enrollment->attendance_rate !== null)
                                            <span class="mt-1 inline-block text-[0.65rem] opacity-90">
                                                {{ (int) round($enrollment->attendance_rate) }}% {{ __('frequência') }}
                                            </span>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- SEÇÃO 2: SEUS HORÁRIOS & PRÓXIMAS AULAS --}}
                <section class="flex flex-col gap-3" aria-label="{{ __('Seus Horários') }}">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-primary dark:text-white">
                                {{ __('Seus Horários') }}
                            </h2>
                            <p class="text-xs text-on-surface-variant">
                                {{ __('Próximas aulas e atividades programadas') }}
                            </p>
                        </div>

                        <a href="{{ route('agenda') }}"
                           class="inline-flex items-center gap-1 text-xs font-bold text-primary transition-all duration-fast hover:translate-x-1 hover:underline">
                            {{ __('Agenda completa') }} →
                        </a>
                    </div>

                    @if ($upcoming->isEmpty())
                        <div class="flex items-center gap-3 rounded-xl border border-glass bg-surface-container-lowest p-4 text-xs text-on-surface-variant">
                            <x-ui.icon name="event_available" size="text-xl" class="text-primary" />
                            {{ __('Nenhum compromisso agendado para os próximos dias.') }}
                        </div>
                    @else
                        <div class="flex flex-col gap-2.5">
                            @foreach ($upcoming->take(3) as $item)
                                <a href="{{ $item->url ?? route('agenda') }}"
                                   class="group relative flex items-center justify-between overflow-hidden rounded-xl border border-glass bg-surface-container-lowest p-4 shadow-sm transition-all duration-normal ease-bounce hover:-translate-y-1 hover:border-primary/40 hover:shadow-md active:scale-95">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary-fixed text-primary font-bold transition-transform duration-normal group-hover:scale-110"
                                             @if ($item->color) style="color: {{ $item->color }}; background-color: {{ $item->color }}1a;" @endif>
                                            <x-ui.icon :name="$item->icon ?? 'event'" size="text-xl" />
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-extrabold text-primary">
                                                    @if ($item->startsAt)
                                                        {{ $item->startsAt->format('H:i') }}
                                                    @endif
                                                </span>
                                                <span class="inline-flex items-center rounded-sm bg-surface-container-high px-1.5 py-0.5 text-[0.65rem] font-medium text-on-surface-variant">
                                                    {{ $item->startsAt?->translatedFormat('D, d/m') }}
                                                </span>
                                            </div>
                                            <h4 class="text-sm font-bold text-on-surface truncate">{{ $item->title }}</h4>
                                            <p class="text-xs text-on-surface-variant truncate">{{ $item->context }}</p>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center ml-2">
                                        <x-ui.icon name="chevron_right" size="text-xl" class="text-on-surface-variant/60 transition-all duration-fast group-hover:translate-x-1 group-hover:text-primary" />
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- SEÇÃO 3: FOGUINHO & DESAFIOS DIÁRIOS --}}
                <section id="desafios-mobile" class="scroll-mt-8" aria-label="{{ __('Desafios Diários') }}">
                    <x-dashboard.streaks :board="$dailyBoard" :friends="$friends" />
                    <div class="mt-4">
                        <x-dashboard.challenges :board="$dailyBoard" />
                    </div>
                </section>

                {{-- SEÇÃO 4: PRÁTICA RÁPIDA / FLASHCARD --}}
                <section aria-label="{{ __('Revisão Rápida') }}">
                    <x-dashboard.flashcard :deck="$deck" />
                </section>

            </div>
        </div>

    </div>

</x-app-layout>
