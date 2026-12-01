<?php

namespace App\Console\Commands\Communities;

use App\Actions\Communities\LinkSharedActivity;
use App\Models\Activity;
use App\Models\Enrollment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * A SaveActivity já liga cada atividade ao salvar. Este comando cobre o que
 * ficou de fora: atividades anteriores à comunidade e as de quem só depois
 * se vinculou à instituição. Roda a cada hora (routes/console.php) e no
 * deploy; atividades sem comunidade continuam sem grupo e são revistas.
 */
#[Signature('communities:link-activities')]
#[Description('Liga as atividades ainda soltas às atividades parecidas dos colegas da mesma instituição e matéria')]
class LinkSharedActivitiesCommand extends Command
{
    public function handle(LinkSharedActivity $linkSharedActivity): int
    {
        $linked = 0;

        Enrollment::query()
            ->ongoing()
            ->whereHas('activities', fn (Builder $query) => $query->whereNull('shared_activity_id'))
            ->with(['user', 'classGroup.subject', 'classGroup.academicTerm'])
            ->chunkById(100, function (Collection $enrollments) use ($linkSharedActivity, &$linked): void {
                foreach ($enrollments as $enrollment) {
                    $enrollment->activities()
                        ->whereNull('shared_activity_id')
                        ->oldest('id')
                        ->each(function (Activity $activity) use ($enrollment, $linkSharedActivity, &$linked): void {
                            $linkSharedActivity->handle($enrollment, $activity);
                            $linked += $activity->shared_activity_id !== null ? 1 : 0;
                        });
                }
            });

        $this->components->info("{$linked} atividade(s) ligada(s) à comunidade da matéria.");

        return self::SUCCESS;
    }
}
