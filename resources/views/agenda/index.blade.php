<x-app-layout>
    {{-- No Desktop, exibe o botão de recolher de volta ao painel inicial caso o usuário tenha aberto /agenda diretamente --}}
    <div class="hidden items-center justify-between rounded-2xl border border-glass bg-surface px-5 py-3 shadow-sm md:flex">
        <div class="flex items-center gap-2.5 text-sm font-bold text-on-surface">
            <span class="flex size-8 items-center justify-center rounded-xl bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container">
                <x-ui.icon name="calendar_month" size="text-lg" />
            </span>
            <span>{{ __('Visualização Completa da Agenda') }}</span>
        </div>

        <a href="{{ route('dashboard') }}"
            class="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-1.5 text-xs font-bold text-on-primary shadow-sm transition duration-fast hover:bg-primary-hover active:scale-95">
            <x-ui.icon name="close_fullscreen" size="text-base" />
            <span>{{ __('Recolher para o Painel') }}</span>
        </a>
    </div>

    <x-academic.general-agenda :calendar="$calendar" :days-ahead="$daysAhead" />
</x-app-layout>
