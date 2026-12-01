<?php

namespace Tests\Feature\Communities;

use App\Enums\EnrollmentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Institution;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Communities\Concerns\CreatesClassmates;
use Tests\TestCase;

class ActivitySuggestionTest extends TestCase
{
    use CreatesClassmates, RefreshDatabase;

    public function test_student_sees_activity_a_classmate_registered(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $classmate = $this->student($institution, $subject);
        $student = $this->student($institution, $subject);
        $this->registerActivity($classmate, ['title' => 'Prova de Limites']);

        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertOk()
            ->assertSee('Prova de Limites')
            ->assertSee('Não tenho');
    }

    public function test_activity_from_another_institution_is_not_suggested(): void
    {
        $subject = Subject::factory()->create(['institution_id' => null]);
        $classmate = $this->student(Institution::factory()->create(), $subject);
        $student = $this->student(Institution::factory()->create(), $subject);
        $this->registerActivity($classmate, ['title' => 'Prova de Limites']);

        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertOk()
            ->assertDontSee('Prova de Limites');
    }

    public function test_activity_from_another_subject_is_not_suggested(): void
    {
        $institution = Institution::factory()->create();
        $classmate = $this->student($institution, Subject::factory()->create(['institution_id' => $institution->id]));
        $student = $this->student($institution, Subject::factory()->create(['institution_id' => $institution->id]));
        $this->registerActivity($classmate, ['title' => 'Prova de Limites']);

        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertDontSee('Prova de Limites');
    }

    public function test_activity_from_a_classmate_who_dropped_the_subject_is_not_suggested(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $classmate = $this->student($institution, $subject);
        $student = $this->student($institution, $subject);
        $this->registerActivity($classmate, ['title' => 'Prova de Limites']);
        $classmate->update(['status' => EnrollmentStatus::Dropped]);

        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertDontSee('Prova de Limites');
    }

    public function test_similar_activity_already_registered_is_not_suggested(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $classmate = $this->student($institution, $subject);
        $student = $this->student($institution, $subject);
        $theirs = $this->registerActivity($classmate, ['title' => 'Lista de Exercícios 3', 'type' => 'homework', 'due_at' => '2026-12-01 23:59']);
        $mine = $this->registerActivity($student, ['title' => 'lista de exercicios 3', 'type' => 'homework', 'due_at' => '2026-12-05 23:59']);

        $this->assertNotNull($mine->shared_activity_id);
        $this->assertSame($theirs->shared_activity_id, $mine->shared_activity_id);
        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertDontSee('Não tenho');
    }

    public function test_exams_on_the_same_day_are_the_same_activity_even_with_different_titles(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $theirs = $this->registerActivity($this->student($institution, $subject), ['title' => 'P1', 'due_at' => '2026-12-10 08:00']);
        $mine = $this->registerActivity($this->student($institution, $subject), ['title' => 'Primeira prova', 'due_at' => '2026-12-10 10:00']);

        $this->assertSame($theirs->shared_activity_id, $mine->shared_activity_id);
    }

    public function test_different_homework_on_the_same_day_stays_separate(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $theirs = $this->registerActivity($this->student($institution, $subject), ['title' => 'Resumo do capítulo 2', 'type' => 'homework', 'due_at' => '2026-12-10 23:59']);
        $mine = $this->registerActivity($this->student($institution, $subject), ['title' => 'Lista 4', 'type' => 'homework', 'due_at' => '2026-12-10 23:59']);

        $this->assertNotSame($theirs->shared_activity_id, $mine->shared_activity_id);
    }

    public function test_adding_a_suggestion_copies_the_activity_without_the_classmate_grade(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $classmate = $this->student($institution, $subject);
        $student = $this->student($institution, $subject);
        $theirs = $this->registerActivity($classmate, [
            'title' => 'Prova de Limites',
            'description' => 'Capítulos 1 a 3',
            'points' => 28,
            'submission_status' => SubmissionStatus::Graded->value,
        ]);

        $this->actingAs($student->user)
            ->post(route('enrollments.suggestions.store', [$student, $theirs->sharedActivity]))
            ->assertRedirect(route('enrollments.show', $student).'#atividades');

        $mine = $student->activities()->sole();
        $this->assertSame('Prova de Limites', $mine->title);
        $this->assertSame('Capítulos 1 a 3', $mine->description);
        $this->assertSame(30.0, $mine->max_points);
        $this->assertTrue($mine->due_at->equalTo($theirs->due_at));
        $this->assertSame($theirs->shared_activity_id, $mine->shared_activity_id);
        $this->assertSame($student->user_id, $mine->created_by_user_id);
        $this->assertSame(SubmissionStatus::Pending, $mine->submissions()->sole()->status);
        $this->assertSame(0, $student->gradeEntries()->count());
    }

    public function test_dismissed_suggestion_disappears_only_for_who_dismissed_it(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $theirs = $this->registerActivity($this->student($institution, $subject), ['title' => 'Prova de Limites']);
        $student = $this->student($institution, $subject);
        $otherStudent = $this->student($institution, $subject);

        $this->actingAs($student->user)
            ->post(route('enrollments.suggestions.dismiss', [$student, $theirs->sharedActivity]))
            ->assertRedirect(route('enrollments.show', $student).'#atividades');

        $this->actingAs($student->user)->get(route('enrollments.show', $student))->assertDontSee('Prova de Limites');
        $this->actingAs($otherStudent->user)->get(route('enrollments.show', $otherStudent))->assertSee('Prova de Limites');
        $this->assertSame(0, $student->activities()->count());
    }

    public function test_suggestion_from_another_community_cannot_be_added_or_dismissed(): void
    {
        $subject = Subject::factory()->create(['institution_id' => null]);
        $theirs = $this->registerActivity($this->student(Institution::factory()->create(), $subject));
        $student = $this->student(Institution::factory()->create(), $subject);

        $this->actingAs($student->user)
            ->post(route('enrollments.suggestions.store', [$student, $theirs->sharedActivity]))
            ->assertNotFound();
        $this->actingAs($student->user)
            ->post(route('enrollments.suggestions.dismiss', [$student, $theirs->sharedActivity]))
            ->assertNotFound();

        $this->assertSame(0, $student->activities()->count());
    }

    public function test_student_cannot_add_a_suggestion_to_someone_elses_enrollment(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $theirs = $this->registerActivity($this->student($institution, $subject));
        $student = $this->student($institution, $subject);
        $intruder = $this->student($institution, $subject);

        $this->actingAs($intruder->user)
            ->post(route('enrollments.suggestions.store', [$student, $theirs->sharedActivity]))
            ->assertNotFound();

        $this->assertSame(0, $student->activities()->count());
    }

    public function test_link_command_groups_activities_registered_before_the_community_existed(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $theirs = $this->registerActivity($this->student($institution, $subject), ['title' => 'Prova de Limites']);
        $mine = $this->registerActivity($this->student($institution, $subject), ['title' => 'Prova de limites']);
        $theirs->forceFill(['shared_activity_id' => null])->saveQuietly();
        $mine->forceFill(['shared_activity_id' => null])->saveQuietly();

        $this->artisan('communities:link-activities')->assertSuccessful();

        $this->assertNotNull($theirs->fresh()->shared_activity_id);
        $this->assertSame($theirs->fresh()->shared_activity_id, $mine->fresh()->shared_activity_id);
    }
}
