{{--
    Convite para ativar as notificações no primeiro acesso (resources/js/pwa.js → notificationOnboarding).
    Só é incluído enquanto users.notifications_prompted_at está vazio e o push está configurado.
--}}
<div x-data="notificationOnboarding(@js(['push' => $pushConfig, 'promptedUrl' => route('notification-settings.prompted')]))"
    x-show="step !== null" x-cloak
    x-on:keydown.escape.window="step === 'ask' ? decline() : close()"
    class="fixed inset-0 z-[60] flex items-end justify-center px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))] sm:items-center sm:pb-6"
    role="dialog" aria-modal="true" aria-labelledby="notification-onboarding-title">

    <div class="absolute inset-0 bg-surface-dim opacity-75" x-show="step !== null" x-transition.opacity
        x-on:click="step === 'ask' ? decline() : close()"></div>

    <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-card p-6 text-center shadow-xl"
        x-show="step !== null"
        x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">

        {{-- Convite --}}
        <template x-if="step === 'ask'">
            <div class="flex flex-col items-center gap-sm">
                <span class="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <x-ui.icon name="notifications_active" size="text-3xl" />
                </span>
                <h2 id="notification-onboarding-title" class="text-lg font-semibold text-on-surface">{{ __('Ativar as notificações?') }}</h2>
                <p class="text-sm text-on-surface-variant">
                    {{ __('Receba no celular os avisos de prazos de provas e atividades, mensagens dos amigos, pedidos de amizade e o lembrete do foguinho.') }}
                </p>
                <p class="text-xs text-on-surface-variant">{{ __('Em seguida o seu celular vai pedir a permissão.') }}</p>

                <div class="mt-sm flex w-full flex-col-reverse gap-sm sm:flex-row sm:justify-center">
                    <x-ui.button type="button" variant="secondary" x-on:click="decline()">{{ __('Agora não') }}</x-ui.button>
                    <x-ui.button type="button" x-on:click="accept()" x-bind:disabled="busy">
                        <x-ui.icon name="notifications" size="text-lg" />
                        <span x-text="busy ? '{{ __('Ativando...') }}' : '{{ __('Ativar') }}'">{{ __('Ativar') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </template>

        {{-- Recusou (aqui ou no pedido do sistema): como ativar depois --}}
        <template x-if="step === 'later'">
            <div class="flex flex-col items-center gap-sm">
                <span class="flex size-14 items-center justify-center rounded-full bg-surface-container-low text-outline">
                    <x-ui.icon name="notifications_off" size="text-3xl" />
                </span>
                <h2 class="text-lg font-semibold text-on-surface">{{ __('Tudo bem, sem notificações por enquanto') }}</h2>
                <p class="text-sm text-on-surface-variant">
                    {{ __('Quando quiser, ative em Configurações → Notificações. Lá você também escolhe quais avisos quer receber.') }}
                </p>
                <p x-show="permission === 'denied'" class="w-full rounded-md bg-surface-container-low px-md py-sm text-left text-sm text-on-surface">
                    {{ __('O seu celular bloqueou as notificações do UniFocus. Para liberar, abra as configurações do app (ou o cadeado ao lado do endereço, no navegador), permita as notificações e depois ative no menu.') }}
                </p>

                <div class="mt-sm flex w-full flex-col-reverse gap-sm sm:flex-row sm:justify-center">
                    <x-ui.button type="button" variant="secondary" x-on:click="close()">{{ __('Entendi') }}</x-ui.button>
                    <x-ui.button :href="route('notification-settings.edit')">
                        <x-ui.icon name="settings" size="text-lg" />
                        {{ __('Abrir Notificações') }}
                    </x-ui.button>
                </div>
            </div>
        </template>
    </div>
</div>
