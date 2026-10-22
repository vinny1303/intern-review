<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teil 4: das Formular und die Übersicht (Views).
 *
 * Voraussetzung: Teil 1 bis 3 sind fertig.
 */
class InternFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_form_has_all_fields(): void
    {
        $response = $this->actingAs(Department::factory()->create()->head)->get(route('interns.create'));

        foreach (['first_name', 'last_name', 'start_date', 'end_date', 'duration_weeks', 'internship_type_id', 'mentor_id', 'tasks', 'tool'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }

        $response->assertSee('action="'.route('interns.store').'"', false);
    }

    public function test_the_mentor_list_shows_only_members_of_the_own_department_without_the_head(): void
    {
        $department = Department::factory()->create();
        $department->head->update(['name' => 'Leonie Leiterin']);
        User::factory()->for($department)->create(['name' => 'Bettina Betreuerin']);
        User::factory()->for(Department::factory())->create(['name' => 'Fremder Betreuer']);

        $this->actingAs($department->head)
            ->get(route('interns.create'))
            ->assertSee('Bettina Betreuerin')
            ->assertDontSee('Fremder Betreuer')
            ->assertDontSee('Leonie Leiterin');
    }

    public function test_the_form_lists_the_internship_types(): void
    {
        InternshipType::factory()->create(['name' => 'Azubi-Anwärter']);

        $this->actingAs(Department::factory()->create()->head)
            ->get(route('interns.create'))
            ->assertSee('Azubi-Anwärter');
    }

    public function test_the_dashboard_links_to_the_form_for_department_heads_only(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();

        $this->actingAs($department->head)->get(route('dashboard'))->assertSee(route('interns.create'));
        $this->actingAs($mentor)->get(route('dashboard'))->assertDontSee(route('interns.create'));
    }

    public function test_the_dashboard_shows_the_message_after_saving(): void
    {
        $department = Department::factory()->create();

        $this->actingAs($department->head)
            ->followingRedirects()
            ->post(route('interns.store'), [
                'first_name' => 'Anna',
                'last_name' => 'Beispiel',
                'start_date' => '2026-11-02',
                'end_date' => '2026-11-13',
                'duration_weeks' => 2,
                'internship_type_id' => InternshipType::factory()->create()->id,
                'mentor_id' => User::factory()->for($department)->create()->id,
            ])
            ->assertOk()
            ->assertSee('Praktikant angelegt.');
    }
}
