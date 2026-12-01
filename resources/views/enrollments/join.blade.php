<x-app-layout>
    <x-ui.page-header :title="__('Entrar em uma turma')" :back="route('enrollments.index')"
        :description="__('Turmas cadastradas pela sua instituição. Aulas e atividades são compartilhadas com os colegas; presença e notas são só suas.')" />

    @if ($errors->any())
        <x-ui.card>
            <x-input-error :messages="collect($errors->get('class_group_ids'))->merge(collect($errors->get('class_group_ids.*'))->flatten())->unique()->all()" />
        </x-ui.card>
    @endif

    @if ($classes->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="groups" :title="__('Nenhuma turma disponível')"
                :description="__('As turmas aparecem quando você se vincula a uma instituição que as cadastrou. Você ainda pode adicionar matérias avulsas.')">
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('profile.edit')" variant="secondary">{{ __('Vincular instituição') }}</x-ui.button>
                    <x-ui.button :href="route('enrollments.create')">{{ __('Adicionar matéria avulsa') }}</x-ui.button>
                </div>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <section class="grid grid-cols-1 gap-md lg:grid-cols-2" aria-label="{{ __('Turmas disponíveis') }}">
            @foreach ($classes as $classGroups)
                @php
                    $first = $classGroups->first();
                    $isTaken = fn ($classGroup): bool => in_array($classGroup->subject_id.'|'.$classGroup->academic_term_id, $takenSubjects, true);
                    $available = $classGroups->reject($isTaken);
                @endphp

                <x-ui.card class="min-w-0">
                    <form method="POST" action="{{ route('enrollments.join.store') }}" class="flex h-full flex-col gap-md">
                        @csrf

                        <div class="flex items-start justify-between gap-sm">
                            <div class="min-w-0">
                                <x-ui.card-title icon="groups" class="break-words [overflow-wrap:anywhere]">{{ $first->name }}</x-ui.card-title>
                                <p class="mt-1 break-words text-xs text-on-surface-variant">
                                    {{ collect([$first->academicTerm->name, $first->academicTerm->institution->name])->join(' · ') }}
                                </p>
                            </div>
                            <x-ui.badge variant="neutral" class="shrink-0 whitespace-nowrap">
                                {{ trans_choice('{1} :count matéria|[2,*] :count matérias', $classGroups->count()) }}
                            </x-ui.badge>
                        </div>

                        <fieldset class="flex flex-col gap-2">
                            <legend class="sr-only">{{ __('Matérias da turma :name', ['name' => $first->name]) }}</legend>

                            @foreach ($classGroups as $classGroup)
                                <label @class([
                                    'flex min-w-0 items-center gap-3 rounded-md bg-surface-container-low px-3 py-2',
                                    'cursor-pointer' => ! $isTaken($classGroup),
                                    'opacity-60' => $isTaken($classGroup),
                                ])>
                                    <input type="checkbox" name="class_group_ids[]" value="{{ $classGroup->id }}"
                                        class="shrink-0 rounded border-outline-variant text-primary focus:ring-primary"
                                        @checked(! $isTaken($classGroup)) @disabled($isTaken($classGroup))>
                                    <x-ui.subject-dot :subject="$classGroup->subject" />
                                    <span class="min-w-0 flex-1 break-words text-sm font-semibold text-on-surface [overflow-wrap:anywhere]">{{ $classGroup->subject->name }}</span>
                                    @if ($isTaken($classGroup))
                                        <x-ui.badge variant="neutral" class="shrink-0 whitespace-nowrap">{{ __('Já cursando') }}</x-ui.badge>
                                    @endif
                                </label>
                            @endforeach
                        </fieldset>

                        <div class="mt-auto flex justify-end">
                            <x-ui.button type="submit" :disabled="$available->isEmpty()">
                                <x-ui.icon name="group_add" size="text-lg" />
                                {{ $available->isEmpty() ? __('Você já está nesta turma') : __('Entrar na turma') }}
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endforeach
        </section>
    @endif
</x-app-layout>
