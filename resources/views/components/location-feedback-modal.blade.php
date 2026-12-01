{{-- Resposta das tentativas de localização. Conteúdo vem de Alpine.store('locationFeedback') em resources/js/app.js. --}}
<x-modal name="location-feedback" maxWidth="md" focusable>
    <div x-data class="flex flex-col items-center gap-sm p-6 text-center" role="alertdialog" aria-labelledby="location-feedback-title">
        <span class="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary">
            <span class="icon text-3xl" aria-hidden="true" x-text="$store.locationFeedback.icon"></span>
        </span>

        <h2 id="location-feedback-title" class="text-lg font-semibold text-on-surface" x-text="$store.locationFeedback.title"></h2>

        <p class="text-sm text-on-surface-variant" x-text="$store.locationFeedback.message"></p>

        <p x-show="$store.locationFeedback.hint"
            class="w-full rounded-md bg-surface-container-low px-md py-sm text-left text-sm text-on-surface"
            x-text="$store.locationFeedback.hint"></p>

        <div class="mt-sm flex w-full flex-col-reverse gap-sm sm:flex-row sm:justify-center">
            <x-ui.button type="button" variant="secondary" x-on:click="$store.locationFeedback.close()">
                {{ __('Fechar') }}
            </x-ui.button>

            <template x-if="$store.locationFeedback.canRetry">
                <x-ui.button type="button" x-on:click="$store.locationFeedback.retry()">
                    {{ __('Tentar novamente') }}
                </x-ui.button>
            </template>

            <template x-if="$store.locationFeedback.reload">
                <x-ui.button type="button" x-on:click="window.location.reload()">
                    {{ __('Recarregar') }}
                </x-ui.button>
            </template>
        </div>
    </div>
</x-modal>
