@props([
    'items',
    'expandable' => false,
])

{{--
    Próximos compromissos no estilo "Reminders" da coluna direita do Learnthru:
    ícone em bloco suave à esquerda, título e data/hora logo abaixo.
--}}
<section class="flex flex-col gap-3" aria-label="{{ __('Próximas') }}">
    <div class="flex items-center justify-between gap-2">
        <h3 class="text-sm font-extrabold tracking-tight text-on-surface">
            {{ __('Próximas') }}
        </h3>

        <a href="{{ route('agenda') }}"
            @if ($expandable) @click.prevent="expand()" @endif
            class="text-xs font-bold text-primary transition duration-fast hover:underline">
            {{ __('Ver agenda') }}
        </a>
    </div>

    @if ($items->isEmpty())
        <div class="flex items-center gap-3 rounded-2xl border border-surface-variant bg-surface-container-low p-3.5 text-xs text-on-surface-variant">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container">
                <x-ui.icon name="event_available" size="text-lg" />
            </span>
            <span>{{ __('Nada programado para os próximos dias.') }}</span>
        </div>
    @else
        <div class="flex flex-col gap-2.5" aria-label="{{ __('Cronograma de entregas e provas') }}">
            @foreach ($items->take(4) as $item)
                @php
                    $tag = $item->url ? 'a' : 'div';
                @endphp

                <{{ $tag }} @if ($item->url) href="{{ $item->url }}" @endif
                    @class([
                        'group flex items-center gap-3 rounded-2xl border p-2.5 transition duration-fast',
                        'border-error bg-error-container text-on-error-container' => $item->isUrgent,
                        'border-transparent bg-surface-container-low hover:border-surface-variant hover:bg-surface-container' => ! $item->isUrgent,
                        'cursor-pointer active:scale-[0.99]' => (bool) $item->url,
                    ])>
                    <span @class([
                        'flex size-10 shrink-0 items-center justify-center rounded-xl transition-transform duration-fast group-hover:scale-105',
                        'bg-card text-error' => $item->isUrgent,
                        'bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container' => ! $item->isUrgent,
                    ]) @if ($item->color && ! $item->isUrgent) style="color: {{ $item->color }}; background-color: {{ $item->color }}1c;" @endif>
                        <x-ui.icon :name="$item->icon ?? 'notifications'" size="text-lg" />
                    </span>

                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-xs font-bold text-on-surface group-hover:text-primary">
                            {{ $item->title }}
                        </span>
                        <span class="truncate text-[0.7rem] text-on-surface-variant">
                            {{ $item->context }}
                        </span>
                        <span @class([
                            'mt-0.5 font-mono text-[0.68rem]',
                            'font-bold text-error' => $item->isUrgent,
                            'text-outline' => ! $item->isUrgent,
                        ])>
                            {{ ucfirst($item->startsAt->translatedFormat('d M Y, D')) }}@unless ($item->isAllDay) • {{ $item->startsAt->format('H:i') }}@endunless
                        </span>
                    </span>
                </{{ $tag }}>
            @endforeach
        </div>
    @endif
</section>
