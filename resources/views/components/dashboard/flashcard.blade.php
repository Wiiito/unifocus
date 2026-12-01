@props([
    'deck',
    'variant' => 'default',
])

{{-- Flashcard 3D da revisão diária, alimentado pelo banco de questões. --}}
@if ($deck->isEmpty())
    <x-ui.card :class="$variant === 'learnthru' ? '!rounded-2xl h-full' : ''">
        <x-ui.empty-state icon="style" :title="__('Revisão diária')"
            :description="__('Quando houver questões cadastradas para as suas matérias, elas aparecem aqui como flashcards.')">
            <x-ui.button :href="route('practice.show')" variant="secondary">{{ __('Ir para a prática') }}</x-ui.button>
        </x-ui.empty-state>
    </x-ui.card>
@else
    @php
        $cards = $deck->map(fn ($question) => [
            'topic' => $question->subject?->name ?? __('Revisão'),
            'tag' => __('Flash Card').' • '.$question->difficulty->label(),
            'question' => $question->statement,
            'answer' => collect([$question->correctOption?->content, $question->explanation])->filter()->join(' — '),
        ])->values();
    @endphp

    <article x-data="flashcard(@js($cards))" @click="flip()" title="{{ __('Clique para virar o card') }}"
        class="perspective h-full cursor-pointer select-none">

        <div @class([
            'preserve-3d relative h-full w-full text-center transition-transform duration-[600ms] ease-normal',
            'min-h-[236px] rounded-2xl' => $variant === 'learnthru',
            'min-h-[250px] rounded-lg' => $variant !== 'learnthru',
        ]) :class="flipped && 'rotate-y-180'">

            {{-- Frente: pergunta --}}
            <div @class([
                'backface-hidden absolute inset-0 flex flex-col items-center justify-center border border-card-border bg-card bg-gradient-to-br from-[rgba(33,150,243,0.06)] to-[rgba(0,97,164,0.02)] px-md shadow-card',
                'rounded-2xl py-5' => $variant === 'learnthru',
                'rounded-lg py-lg' => $variant !== 'learnthru',
            ])>
                <span class="mb-2.5 rounded-full border border-primary-fixed-dim bg-primary-fixed px-3.5 py-1 font-mono text-xs font-extrabold uppercase tracking-[0.12em] text-primary dark:border-primary dark:bg-primary-container dark:text-white"
                    x-text="card.tag">{{ $cards[0]['tag'] }}</span>

                <h3 @class([
                    'mb-2 font-extrabold text-primary dark:text-white',
                    'text-xl lg:text-2xl line-clamp-1' => $variant === 'learnthru',
                    'text-[1.45rem] md:text-[1.85rem]' => $variant !== 'learnthru',
                ]) x-text="card.topic">{{ $cards[0]['topic'] }}</h3>

                <p class="mx-auto mb-4 line-clamp-3 max-w-[440px] shrink-0 text-sm leading-relaxed text-on-surface" x-text="card.question">
                    {{ $cards[0]['question'] }}
                </p>

                <button type="button" @click.stop="reveal()"
                    class="inline-flex items-center gap-1.5 rounded-full bg-primary px-5 py-2 text-xs font-bold text-on-primary shadow-sm transition duration-fast hover:bg-primary-hover active:scale-95">
                    <x-ui.icon name="play_arrow" filled size="text-lg" />
                    <span>{{ __('Ver resposta') }}</span>
                </button>

                <span class="mt-2 flex items-center gap-1 text-[0.72rem] text-on-surface-variant">
                    <x-ui.icon name="touch_app" size="text-sm" />
                    {{ __('Toque no card para virar') }}
                </span>
            </div>

            {{-- Verso: resposta --}}
            <div @class([
                'backface-hidden rotate-y-180 absolute inset-0 flex flex-col items-center justify-center border border-white/20 bg-gradient-to-br from-primary to-secondary px-md text-on-primary shadow-card-hover dark:border-slate-900/15',
                'rounded-2xl py-5' => $variant === 'learnthru',
                'rounded-lg py-lg' => $variant !== 'learnthru',
            ])>
                <span class="mb-2 rounded-full bg-white/20 px-3 py-1 font-mono text-xs font-bold uppercase tracking-[0.12em] text-white dark:bg-slate-900/20 dark:text-slate-900">
                    {{ __('Resposta • Conceito Chave') }}
                </span>

                <h3 @class([
                    'mb-2 font-bold text-white dark:text-slate-900',
                    'text-xl lg:text-2xl line-clamp-1' => $variant === 'learnthru',
                    'text-[1.45rem] md:text-[1.85rem]' => $variant !== 'learnthru',
                ]) x-text="card.topic"></h3>

                <p class="mx-auto mb-4 line-clamp-4 max-w-[440px] shrink-0 text-sm leading-relaxed text-white/90 dark:text-slate-900/90" x-text="card.answer"></p>

                <button type="button" @click.stop="next()"
                    class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2 text-xs font-bold text-primary shadow-sm transition duration-fast hover:bg-white/90 active:scale-95 dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800">
                    <x-ui.icon name="sync" size="text-lg" />
                    <span>{{ __('Próximo Card') }}</span>
                </button>
            </div>
        </div>
    </article>
@endif
