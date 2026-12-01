@props(['enrollments'])

{{--
    Resumo de Notas no Desktop: inspirado na seção "Classes" da referência Learnthru,
    mantendo estritamente os tons azuis da paleta oficial do UniFocus.
--}}
<section class="flex flex-col gap-3" aria-label="{{ __('Resumo de Notas') }}">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-base font-extrabold tracking-tight text-on-surface lg:text-lg">
            {{ __('Resumo de Notas') }}
        </h2>

        <a href="{{ route('report-card') }}"
            class="inline-flex items-center gap-1 rounded-full border border-glass bg-surface px-3.5 py-1.5 text-xs font-bold text-on-surface shadow-sm transition duration-fast hover:border-primary hover:text-primary">
            <span>{{ __('Ver Boletim') }}</span>
            <x-ui.icon name="chevron_right" size="text-base" />
        </a>
    </div>

    @if ($enrollments->isEmpty())
        <x-ui.card class="!rounded-2xl">
            <x-ui.empty-state icon="menu_book" :title="__('Nenhuma matéria em andamento')"
                :description="__('Adicione as matérias que você está cursando para acompanhar notas e faltas.')">
                <x-ui.button :href="route('enrollments.create')">{{ __('Adicionar matéria') }}</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        @php
            $gradients = [
                'bg-gradient-to-br from-primary to-primary-hover text-on-primary shadow-[0_10px_24px_rgba(0,97,164,0.22)]',
                'bg-gradient-to-br from-secondary to-secondary-container text-on-secondary shadow-[0_10px_24px_rgba(43,91,181,0.20)]',
                'bg-gradient-to-br from-tertiary to-tertiary-container text-on-tertiary shadow-[0_10px_24px_rgba(33,99,141,0.20)]',
            ];
        @endphp

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            @foreach ($enrollments as $enrollment)
                @php
                    $subject = $enrollment->subject();
                    $rules = $enrollment->academicRules();
                    $points = $enrollment->final_grade;
                    $gradientClass = $gradients[$loop->index % count($gradients)];
                    $formattedPoints = $points === null ? '—' : \Illuminate\Support\Number::format($points, maxPrecision: 2);
                @endphp

                <a href="{{ route('enrollments.show', $enrollment) }}"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-2xl p-5 transition-all duration-normal ease-bounce hover:-translate-y-1 hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-primary {{ $gradientClass }}">
                    {{-- Brilho suave decorativo --}}
                    <div class="pointer-events-none absolute -right-8 -top-8 size-28 rounded-full bg-white/10 blur-xl transition-transform duration-normal group-hover:scale-125"></div>

                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="line-clamp-1 text-base font-extrabold leading-snug tracking-tight" title="{{ $subject->name }}">
                                {{ $subject->name }}
                            </h3>

                            <span class="shrink-0 rounded-full bg-white/20 px-2.5 py-0.5 font-mono text-[0.7rem] font-bold backdrop-blur-sm">
                                {{ $subject->code }}
                            </span>
                        </div>

                        {{-- Pílula de nota em destaque --}}
                        <div class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/20 px-3 py-1 backdrop-blur-sm">
                            <span class="flex size-6 items-center justify-center rounded-full bg-white text-xs font-extrabold text-primary">
                                <x-ui.icon name="grade" filled size="text-sm" />
                            </span>
                            <span class="font-mono text-sm font-extrabold">
                                {{ $formattedPoints }}{{ $rules ? ' / '.$rules->totalPoints : '' }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-1 border-t border-white/15 pt-3 text-xs opacity-90">
                        <span class="flex items-center gap-1.5">
                            <x-ui.icon name="analytics" size="text-sm" />
                            <span>
                                @if ($rules)
                                    {{ __('Meta de aprovação: :min pts', ['min' => \Illuminate\Support\Number::format($rules->passingPoints(), maxPrecision: 1)]) }}
                                @else
                                    {{ __('Acompanhar notas da matéria') }}
                                @endif
                            </span>
                        </span>

                        <span class="flex items-center gap-1.5">
                            <x-ui.icon name="event_available" size="text-sm" />
                            <span>
                                @if ($enrollment->attendance_rate !== null)
                                    {{ __(':rate% de frequência', ['rate' => (int) round($enrollment->attendance_rate)]) }}
                                @else
                                    {{ __('Frequência em acompanhamento') }}
                                @endif
                            </span>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>
