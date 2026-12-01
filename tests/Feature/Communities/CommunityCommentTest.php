<?php

namespace Tests\Feature\Communities;

use App\Models\CommunityComment;
use App\Models\Institution;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Communities\Concerns\CreatesClassmates;
use Tests\TestCase;

class CommunityCommentTest extends TestCase
{
    use CreatesClassmates, RefreshDatabase;

    public function test_board_comment_is_visible_to_classmates_of_the_same_institution(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $student = $this->student($institution, $subject);
        $classmate = $this->student($institution, $subject);

        $this->actingAs($student->user)
            ->post(route('enrollments.comments.store', $student), ['body' => 'Alguém monta grupo de estudo?'])
            ->assertRedirect(route('enrollments.show', $student).'#mural');

        $this->actingAs($classmate->user)
            ->get(route('enrollments.show', $classmate))
            ->assertSee('Alguém monta grupo de estudo?');
    }

    public function test_board_is_not_shared_with_another_institution(): void
    {
        $subject = Subject::factory()->create(['institution_id' => null]);
        $student = $this->student(Institution::factory()->create(), $subject);
        $outsider = $this->student(Institution::factory()->create(), $subject);

        $this->actingAs($student->user)->post(route('enrollments.comments.store', $student), ['body' => 'Alguém monta grupo de estudo?']);

        $this->actingAs($outsider->user)
            ->get(route('enrollments.show', $outsider))
            ->assertDontSee('Alguém monta grupo de estudo?');
    }

    public function test_student_without_institution_cannot_post_on_the_board(): void
    {
        $student = $this->student(Institution::factory()->create(), Subject::factory()->create(['institution_id' => null]));
        $student->user->memberships()->delete();

        $this->actingAs($student->user)
            ->post(route('enrollments.comments.store', $student), ['body' => 'Oi'])
            ->assertNotFound();

        $this->assertSame(0, CommunityComment::count());
    }

    public function test_comment_cannot_be_posted_through_someone_elses_enrollment(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $student = $this->student($institution, $subject);
        $intruder = $this->student($institution, $subject);

        $this->actingAs($intruder->user)
            ->post(route('enrollments.comments.store', $student), ['body' => 'Oi'])
            ->assertNotFound();
    }

    public function test_comment_body_is_required(): void
    {
        $institution = Institution::factory()->create();
        $student = $this->student($institution, Subject::factory()->create(['institution_id' => $institution->id]));

        $this->actingAs($student->user)
            ->post(route('enrollments.comments.store', $student), ['body' => ''])
            ->assertSessionHasErrors(['body' => 'O campo comentário é obrigatório.']);
    }

    public function test_classmates_with_the_same_activity_can_discuss_it(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $student = $this->student($institution, $subject);
        $classmate = $this->student($institution, $subject);
        $mine = $this->registerActivity($student, ['title' => 'Prova de Limites']);
        $theirs = $this->registerActivity($classmate, ['title' => 'Prova de limites']);

        $this->actingAs($student->user)
            ->post(route('enrollments.activities.comments.store', [$student, $mine]), ['body' => 'Cai derivada?'])
            ->assertRedirect(route('enrollments.activities.edit', [$student, $mine]).'#comentarios');

        $this->actingAs($classmate->user)
            ->get(route('enrollments.activities.edit', [$classmate, $theirs]))
            ->assertSee('Comentários da turma')
            ->assertSee('Cai derivada?');
    }

    public function test_activity_without_classmates_has_no_discussion(): void
    {
        $institution = Institution::factory()->create();
        $student = $this->student($institution, Subject::factory()->create(['institution_id' => $institution->id]));
        $mine = $this->registerActivity($student);

        $this->actingAs($student->user)
            ->get(route('enrollments.activities.edit', [$student, $mine]))
            ->assertDontSee('Comentários da turma');

        $this->actingAs($student->user)
            ->post(route('enrollments.activities.comments.store', [$student, $mine]), ['body' => 'Oi'])
            ->assertNotFound();
    }

    public function test_comment_content_is_escaped(): void
    {
        $institution = Institution::factory()->create();
        $student = $this->student($institution, Subject::factory()->create(['institution_id' => $institution->id]));

        $this->actingAs($student->user)->post(route('enrollments.comments.store', $student), ['body' => "<script>alert('x')</script>"]);

        $this->actingAs($student->user)
            ->get(route('enrollments.show', $student))
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('x')</script>", false);
    }

    public function test_student_deletes_only_their_own_comments(): void
    {
        $institution = Institution::factory()->create();
        $subject = Subject::factory()->create(['institution_id' => $institution->id]);
        $student = $this->student($institution, $subject);
        $classmate = $this->student($institution, $subject);
        $this->actingAs($classmate->user)->post(route('enrollments.comments.store', $classmate), ['body' => 'Do colega']);
        $this->actingAs($student->user)->post(route('enrollments.comments.store', $student), ['body' => 'Meu']);
        $theirs = CommunityComment::firstWhere('body', 'Do colega');
        $mine = CommunityComment::firstWhere('body', 'Meu');

        $this->actingAs($student->user)->delete(route('community-comments.destroy', $theirs))->assertNotFound();
        $this->actingAs($student->user)->delete(route('community-comments.destroy', $mine))->assertRedirect();

        $this->assertModelExists($theirs);
        $this->assertModelMissing($mine);
    }
}
