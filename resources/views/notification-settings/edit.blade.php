<x-app-layout>
    <x-ui.page-header :title="__('Notificações')" :description="__('Avisos do UniFocus direto no seu celular.')" />

    {{-- Push neste dispositivo (resources/js/pwa.js → pushNotifications) --}}
    <x-ui.card>
        <x-ui.card-title icon="smartphone" class="mb-sm">{{ __('Neste dispositivo') }}</x-ui.card-title>

        @if (! $pushConfig['publicKey'])
            <p class="text-sm text-on-surface-variant">{{ __('As notificações push ainda não estão disponíveis no UniFocus.') }}</p>
        @else
            <div x-data="pushNotifications(@js($pushConfig))" class="flex flex-col gap-sm text-sm">
                <template x-if="needsInstall">
                    <p class="text-on-surface-variant">
                        {{ __('No iPhone, instale o app (Compartilhar → Adicionar à Tela de Início) e abra por ele para receber notificações.') }}
                    </p>
                </template>

                <template x-if="! supported && ! needsInstall">
                    <p class="text-on-surface-variant">{{ __('Este navegador não recebe notificações push.') }}</p>
                </template>

                <template x-if="supported && permission === 'denied'">
                    <div class="flex flex-col gap-1">
                        <p class="flex items-center gap-1.5 font-semibold text-error">
                            <x-ui.icon name="block" size="text-lg" />
                            {{ __('Notificações bloqueadas no celular') }}
                        </p>
                        <p class="text-on-surface-variant">
                            {{ __('Libere nas configurações do app (Apps → UniFocus → Notificações) ou, no navegador, no cadeado ao lado do endereço. Depois volte aqui e toque em Ativar.') }}
                        </p>
                    </div>
                </template>

                <template x-if="supported && permission !== 'denied' && ! subscribed">
                    <div class="flex items-center justify-between gap-sm">
                        <p class="flex items-center gap-1.5 text-on-surface-variant">
                            <x-ui.icon name="notifications_off" size="text-lg" />
                            {{ __('Notificações desativadas neste dispositivo.') }}
                        </p>
                        <x-ui.button type="button" class="shrink-0 !px-4 !py-1.5" x-on:click="enable()" x-bind:disabled="busy" x-bind:data-busy="busy || null">
                            {{ __('Ativar') }}
                        </x-ui.button>
                    </div>
                </template>

                <template x-if="supported && subscribed">
                    <div class="flex items-center justify-between gap-sm">
                        <p class="flex items-center gap-1.5 text-on-surface">
                            <x-ui.icon name="notifications_active" size="text-lg" class="text-primary" />
                            {{ __('Notificações ativas neste dispositivo.') }}
                        </p>
                        <x-ui.button type="button" variant="secondary" class="shrink-0 !px-4 !py-1.5" x-on:click="disable()" x-bind:disabled="busy" x-bind:data-busy="busy || null">
                            {{ __('Desativar') }}
                        </x-ui.button>
                    </div>
                </template>

                <p x-show="error" x-text="error" class="text-xs text-error"></p>
            </div>
        @endif
    </x-ui.card>

    {{-- Tipos de aviso --}}
    <x-ui.card>
        <x-ui.card-title icon="tune" class="mb-1">{{ __('O que você quer receber') }}</x-ui.card-title>
        <p class="mb-md text-xs text-on-surface-variant">
            {{ __('Vale para todos os seus dispositivos. Os avisos continuam aparecendo no sino do app.') }}
        </p>

        <form method="POST" action="{{ route('notification-settings.update') }}" class="flex flex-col gap-md">
            @csrf
            @method('PUT')

            <ul class="flex flex-col divide-y divide-surface-variant">
                @foreach ($categories as $category)
                    <li>
                        <label for="category-{{ $category->value }}" class="flex cursor-pointer items-center justify-between gap-sm py-sm">
                            <span class="flex min-w-0 items-center gap-sm">
                                <x-ui.icon :name="$category->icon()" size="text-xl" class="text-outline" />
                                <span class="flex min-w-0 flex-col">
                                    <span class="font-semibold text-on-surface">{{ $category->label() }}</span>
                                    <span class="text-xs text-on-surface-variant">{{ $category->description() }}</span>
                                </span>
                            </span>

                            <input type="checkbox" id="category-{{ $category->value }}" name="categories[{{ $category->value }}]" value="1"
                                @checked(old("categories.{$category->value}", $user->wantsPushFor($category)))
                                class="peer sr-only" />
                            <span aria-hidden="true"
                                class="relative h-6 w-11 shrink-0 rounded-full bg-outline-variant transition duration-fast
                                       after:absolute after:start-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition-all after:duration-fast
                                       peer-checked:bg-primary peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-2"></span>
                        </label>
                    </li>
                @endforeach
            </ul>

            <div class="flex justify-end">
                <x-ui.button type="submit">{{ __('Salvar preferências') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-app-layout>
