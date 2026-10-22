<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Welche Praktikanten darf ein Benutzer sehen? (Konzept, Kapitel 4)
 *
 * Diese Tests beschreiben den Scope Intern::visibleTo().
 */
class InternVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mentor_sees_their_own_interns(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();
        $this->createIntern('Anna', $mentor);
        $this->createIntern('Ben', $mentor);

        $this->assertVisibleInterns(['Anna', 'Ben'], $mentor);
    }

    public function test_a_mentor_does_not_see_the_interns_of_other_mentors(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();
        $otherMentor = User::factory()->for($department)->create();
        $this->createIntern('Anna', $mentor);
        $this->createIntern('Ben', $otherMentor);

        $this->assertVisibleInterns(['Anna'], $mentor);
    }

    public function test_a_department_head_sees_all_interns_of_their_department(): void
    {
        $department = Department::factory()->create();
        $this->createIntern('Anna', User::factory()->for($department)->create());
        $this->createIntern('Ben', User::factory()->for($department)->create());

        $this->assertVisibleInterns(['Anna', 'Ben'], $department->head);
    }

    public function test_a_department_head_does_not_see_interns_of_other_departments(): void
    {
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        $this->createIntern('Anna', User::factory()->for($department)->create());
        $this->createIntern('Clara', User::factory()->for($otherDepartment)->create());

        $this->assertVisibleInterns(['Anna'], $department->head);
    }

    public function test_a_user_who_is_neither_mentor_nor_head_sees_no_interns(): void
    {
        $department = Department::factory()->create();
        $colleague = User::factory()->for($department)->create();
        $this->createIntern('Anna', User::factory()->for($department)->create());

        $this->assertVisibleInterns([], $colleague);
    }

    /**
     * Legt einen Praktikanten mit Vornamen und Betreuer an.
     */
    private function createIntern(string $firstName, User $mentor): Intern
    {
        return Intern::factory()->for($mentor, 'mentor')->create(['first_name' => $firstName]);
    }

    /**
     * Prüft, dass der Benutzer genau diese Praktikanten sieht (Reihenfolge egal).
     *
     * @param  list<string>  $expectedNames  Vornamen
     */
    private function assertVisibleInterns(array $expectedNames, User $user): void
    {
        $this->assertEqualsCanonicalizing(
            $expectedNames,
            Intern::visibleTo($user)->pluck('first_name')->all(),
        );
    }
}
