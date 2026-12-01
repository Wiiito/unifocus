<?php

namespace Tests\Feature\Enrollments;

use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JoinClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('enrollments.join.create'))->assertRedirect(route('login'));
        $this->post(route('enrollments.join.store'))->assertRedirect(route('login'));
    }

    public function test_join_page_lists_the_shared_classes_of_the_students_institutions_only(): void
    {
        $term = AcademicTerm::factory()->create();
        $user = $this->memberOf($term->institution);
        $this->sharedClassGroup($term, 'CCN3', 'Banco de Dados');
        $this->sharedClassGroup(AcademicTerm::factory()->create(), 'OUTRA9', 'Matéria de outra instituição');

        $this->actingAs($user)
            ->get(route('enrollments.join.create'))
            ->assertOk()
            ->assertSee('CCN3')
            ->assertSee('Banco de Dados')
            ->assertDontSee('OUTRA9');
    }

    public function test_joining_enrolls_the_student_in_the_existing_class_groups(): void
    {
        $term = AcademicTerm::factory()->create();
        $user = $this->memberOf($term->institution);
        $databases = $this->sharedClassGroup($term, 'CCN3', 'Banco de Dados');
        $calculus = $this->sharedClassGroup($term, 'CCN3', 'Cálculo I');

        $this->actingAs($user)
            ->post(route('enrollments.join.store'), ['class_group_ids' => [$databases->id, $calculus->id]])
            ->assertRedirect(route('enrollments.index'))
            ->assertSessionHas('flash', 'Você entrou na turma: 2 matérias adicionadas.');

        $this->assertEqualsCanonicalizing(
            [$databases->id, $calculus->id],
            $user->enrollments()->pluck('class_group_id')->all(),
        );
        $this->assertSame(2, ClassGroup::count());
    }

    public function test_at_least_one_subject_is_required(): void
    {
        $user = $this->memberOf(Institution::factory()->create());

        $this->actingAs($user)
            ->post(route('enrollments.join.store'), ['class_group_ids' => []])
            ->assertSessionHasErrors('class_group_ids');
    }

    public function test_rejects_a_class_of_an_institution_the_student_is_not_linked_to(): void
    {
        $user = $this->memberOf(Institution::factory()->create());
        $foreignClassGroup = $this->sharedClassGroup(AcademicTerm::factory()->create(), 'CCN3', 'Banco de Dados');

        $this->actingAs($user)
            ->post(route('enrollments.join.store'), ['class_group_ids' => [$foreignClassGroup->id]])
            ->assertSessionHasErrors('class_group_ids.0');

        $this->assertSame(0, Enrollment::count());
    }

    public function test_rejects_another_students_personal_class_group(): void
    {
        $term = AcademicTerm::factory()->create();
        $user = $this->memberOf($term->institution);
        $personalClassGroup = ClassGroup::factory()
            ->for(Subject::factory()->for($term->institution))
            ->for($term)
            ->create();

        $this->actingAs($user)
            ->post(route('enrollments.join.store'), ['class_group_ids' => [$personalClassGroup->id]])
            ->assertSessionHasErrors('class_group_ids.0');

        $this->assertSame(0, Enrollment::count());
    }

    public function test_rejects_a_subject_the_student_already_takes_in_the_term(): void
    {
        $term = AcademicTerm::factory()->create();
        $user = $this->memberOf($term->institution);
        $databases = $this->sharedClassGroup($term, 'CCN3', 'Banco de Dados');
        ClassGroup::factory()->for($databases->subject)->for($term)->for($user, 'createdBy')
            ->has(Enrollment::factory()->for($user))
            ->create();

        $this->actingAs($user)
            ->post(route('enrollments.join.store'), ['class_group_ids' => [$databases->id]])
            ->assertSessionHasErrors(['class_group_ids' => 'Você já está matriculado em Banco de Dados neste período.']);

        $this->assertSame(0, $databases->enrollments()->count());
    }

    private function sharedClassGroup(AcademicTerm $term, string $name, string $subjectName): ClassGroup
    {
        return ClassGroup::factory()
            ->shared()
            ->for(Subject::factory()->for($term->institution)->state(['name' => $subjectName]))
            ->for($term)
            ->create(['name' => $name]);
    }

    private function memberOf(Institution $institution): User
    {
        $user = User::factory()->create();
        $user->memberships()->create(['institution_id' => $institution->id]);

        return $user;
    }
}
