<?php

namespace Tests\Feature;

use App\Enums\EvaluationStatus;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mentor_sees_only_their_own_interns(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();
        Intern::factory()->for($mentor, 'mentor')->create(['first_name' => 'Anna', 'last_name' => 'Beispiel']);
        Intern::factory()->for(User::factory()->for($department), 'mentor')->create(['first_name' => 'Ben', 'last_name' => 'Beispiel']);

        $this->actingAs($mentor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Anna Beispiel')
            ->assertDontSee('Ben Beispiel');
    }

    public function test_a_department_head_sees_the_interns_of_the_department_with_their_mentor(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create(['name' => 'Bettina Betreuer']);
        Intern::factory()->for($mentor, 'mentor')->create(['first_name' => 'Anna', 'last_name' => 'Beispiel']);

        $this->actingAs($department->head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Anna Beispiel')
            ->assertSee('<th>Betreuer</th>', false)
            ->assertSee('Bettina Betreuer');
    }

    public function test_a_mentor_does_not_see_the_mentor_column(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();
        Intern::factory()->for($mentor, 'mentor')->create();

        $this->actingAs($mentor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<th>Betreuer</th>', false);
    }

    public function test_the_dashboard_shows_the_evaluation_status(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();
        Intern::factory()->for($mentor, 'mentor')->create();
        Evaluation::factory()->for(Intern::factory()->for($mentor, 'mentor'))->create();
        Evaluation::factory()->for(Intern::factory()->for($mentor, 'mentor'))->create(['status' => EvaluationStatus::Submitted, 'submitted_at' => '2026-09-24']);
        Evaluation::factory()->for(Intern::factory()->for($mentor, 'mentor'))->create(['status' => EvaluationStatus::Approved, 'final_review_date' => '2026-09-25']);

        $this->actingAs($mentor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('noch nicht begonnen')
            ->assertSee('in Arbeit')
            ->assertSee('zur Prüfung seit 24.09.2026')
            ->assertSee('freigegeben am 25.09.2026');
    }

    public function test_the_dashboard_shows_the_period_with_its_duration(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();
        Intern::factory()
            ->for($mentor, 'mentor')
            ->create(['start_date' => '2026-09-14', 'end_date' => '2026-09-25']);

        $this->actingAs($mentor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('14.09.2026 – 25.09.2026')
            ->assertSee('(2 Wochen)');
    }

    public function test_names_are_shown_as_text_and_never_run_as_html(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();
        Intern::factory()->for($mentor, 'mentor')->create(['first_name' => '<script>alert(1)</script>']);

        $this->actingAs($mentor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_dashboard_says_when_there_are_no_interns(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Keine Praktikanten vorhanden.');
    }
}
