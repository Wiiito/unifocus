<aside aria-label="{{ __('Navegação Lateral') }}"
    class="z-20 hidden shrink-0 flex-col justify-between bg-surface py-6 transition-colors duration-normal md:sticky md:top-0 md:flex md:h-screen md:w-[236px] lg:w-[256px]">

    <div class="flex flex-col gap-7">
        {{-- Marca estilo Learnthru (horizontal e limpa) --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-6 transition-opacity duration-fast hover:opacity-90">
            <x-application-logo class="size-10 shrink-0 drop-shadow-sm" />
            <div class="flex min-w-0 flex-col">
                <span class="truncate text-xl font-extrabold tracking-tight text-primary dark:text-white">
                    UniFocus
                </span>
            </div>
        </a>

        {{-- Navegação (sem "Agenda" no Desktop; aba ativa interligada ao fundo central) --}}
        <nav class="flex flex-col gap-2 pl-4 pr-0" role="navigation">
            <x-ui.sidebar-link :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">
                {{ __('Início') }}
            </x-ui.sidebar-link>

            <x-ui.sidebar-link :href="route('enrollments.index')" icon="menu_book" :active="request()->routeIs('enrollments.*')">
                {{ __('Matérias') }}
            </x-ui.sidebar-link>

            <x-ui.sidebar-link :href="route('report-card')" icon="description" :active="request()->routeIs('report-card')">
                {{ __('Boletim') }}
            </x-ui.sidebar-link>

            <x-ui.sidebar-link :href="route('practice.show')" icon="psychology" :active="request()->routeIs('practice.*')">
                {{ __('Praticar') }}
            </x-ui.sidebar-link>

            <x-ui.sidebar-link :href="route('friends.index')" icon="group" :active="request()->routeIs('friends.*')">
                {{ __('Amigos') }}
            </x-ui.sidebar-link>

            <x-ui.sidebar-link :href="route('messages.index')" icon="chat_bubble" :active="request()->routeIs('messages.*')">
                {{ __('Mensagens') }}
            </x-ui.sidebar-link>
        </nav>
    </div>

    {{-- Rodapé da Sidebar: Meta Diária existente estilizada de forma clean --}}
    @isset($dailyBoard)
        <div class="mt-auto px-4 pt-4">
            <a href="{{ route('dashboard') }}#desafios"
                class="group block rounded-2xl border border-surface-variant bg-surface-container-low p-4 text-center transition duration-normal hover:-translate-y-0.5 hover:border-primary hover:bg-surface-container">
                <div class="mx-auto mb-2.5 flex size-11 items-center justify-center rounded-full bg-primary-fixed text-primary transition-transform duration-normal group-hover:scale-110 dark:bg-primary-container dark:text-on-primary-container">
                    <x-ui.icon :name="$dailyBoard->isComplete() ? 'verified' : 'local_fire_department'" filled size="text-2xl"
                        :class="$dailyBoard->isComplete() ? 'text-primary' : 'text-streak'" />
                </div>

                <div class="mb-1 flex items-center justify-between text-xs font-extrabold text-on-surface">
                    <span>{{ __('Meta Diária') }}</span>
                    <span class="font-mono text-primary">{{ $dailyBoard->percentage() }}%</span>
                </div>

                <x-ui.progress class="mb-2 !h-1.5" :value="$dailyBoard->percentage()"
                    :variant="$dailyBoard->isComplete() ? 'success' : 'primary'" :label="__('Meta Diária')" />

                <p class="text-[0.72rem] leading-snug text-on-surface-variant">
                    {{ $dailyBoard->isComplete() ? __('Foguinho garantido hoje!') : __('Conclua seus desafios diários') }}
                </p>
            </a>
        </div>
    @endisset
</aside>
