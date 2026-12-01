@props([
    'icon',
    'active' => false,
])

<a {{ $attributes->class([
    'group relative flex items-center gap-3 py-3 pl-4 text-[0.92rem] select-none transition-colors duration-fast',
    'sidebar-link-connected rounded-l-full rounded-r-none pr-5 font-bold text-primary' => $active,
    'mr-4 rounded-xl pr-3.5 font-semibold text-on-surface-variant hover:bg-surface-container-low hover:text-primary' => ! $active,
]) }} @if ($active) aria-current="page" @endif>
    <span @class([
        'flex size-9 shrink-0 items-center justify-center rounded-full transition-transform duration-fast group-hover:scale-105',
        'bg-primary-fixed text-primary dark:bg-primary-container dark:text-on-primary-container shadow-sm' => $active,
        'text-outline group-hover:text-primary' => ! $active,
    ])>
        <x-ui.icon :name="$icon" :filled="$active" size="text-[21px]" />
    </span>

    <span class="truncate">{{ $slot }}</span>
</a>
