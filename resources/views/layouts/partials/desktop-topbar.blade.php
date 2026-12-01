@props([
    'hideProfile' => false,
])

@php
    $user = auth()->user();
    $formattedDate = ucfirst(now()->translatedFormat('d M Y, l'));
@endphp

{{--
    Barra superior integrada da coluna central no Desktop (substitui a barra de pesquisa
    da referência Learnthru pelas ações rápidas do UniFocus + data à direita).
--}}
<div class="hidden md:flex items-center justify-between gap-4">
    {{-- Pílula de ações rápidas (no lugar da barra Search da referência) --}}
    <div class="inline-flex items-center gap-2 rounded-full border border-glass bg-surface px-3 py-1.5 shadow-sm transition-colors duration-normal">
        {{-- Sequência de Foguinho --}}
        @isset($dailyBoard)
            <a href="{{ route('dashboard') }}#desafios"
                class="transition duration-bounce ease-bounce hover:scale-[1.03] active:scale-95"
                aria-label="{{ trans_choice('{0} Foguinho apagado|{1} :count dia de foguinho|[2,*] :count dias de foguinho', $dailyBoard->streakCount()) }}">
                <x-streak.flame :count="$dailyBoard->streakCount()" class="!px-3 !py-1" />
            </a>

            <span class="h-5 w-px bg-surface-variant" aria-hidden="true"></span>
        @endisset

        {{-- Sino de Notificações --}}
        @include('layouts.partials.notification-bell', ['align' => 'left'])

        {{-- Alternador de Tema --}}
        <button type="button" x-data @click="$store.theme.toggle()"
            :aria-label="$store.theme.isDark ? '{{ __('Ativar tema claro') }}' : '{{ __('Ativar tema escuro') }}'"
            :title="$store.theme.isDark ? '{{ __('Tema claro') }}' : '{{ __('Tema escuro') }}'"
            class="flex size-10 items-center justify-center rounded-full bg-surface-container-low text-primary
                   transition duration-fast hover:bg-surface-container active:scale-90">
            <x-ui.icon name="dark_mode" x-show="! $store.theme.isDark" />
            <x-ui.icon name="light_mode" x-show="$store.theme.isDark" x-cloak />
        </button>

        {{-- Configurações da Conta --}}
        <x-dropdown align="left" width="48">
            <x-slot name="trigger">
                <button type="button" aria-label="{{ __('Configurações') }}" title="{{ __('Configurações') }}"
                    class="flex size-10 items-center justify-center rounded-full bg-surface-container-low text-primary
                           transition duration-fast hover:bg-surface-container active:scale-90">
                    <x-ui.icon name="settings" />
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
    </div>

    {{-- Lado direito: Data atual (e atalho de perfil apenas nas abas internas onde não há a coluna direita) --}}
    <div class="flex items-center gap-3">
        <span class="text-xs font-semibold tracking-wide text-on-surface-variant lg:text-sm">
            {{ $formattedDate }}
        </span>

        @unless ($hideProfile)
            <a href="{{ route('profile.edit') }}"
                title="{{ __('Perfil de :name', ['name' => $user?->name]) }}"
                aria-label="{{ __('Perfil do Estudante') }}"
                class="flex items-center gap-2 rounded-full border border-glass bg-surface py-1 pl-1 pr-3 shadow-sm transition duration-fast hover:border-primary">
                <span class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br from-primary-container to-primary text-xs font-bold text-on-primary">
                    @if ($user?->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-full object-cover" />
                    @else
                        {{ str($user?->name ?? 'U')->substr(0, 1)->upper() }}
                    @endif
                </span>
                <span class="max-w-[130px] truncate text-xs font-bold text-on-surface">
                    {{ str($user?->name)->before(' ') }}
                </span>
            </a>
        @endunless
    </div>
</div>
