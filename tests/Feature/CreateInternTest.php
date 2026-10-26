<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teil 3: Formular aufrufen und Praktikanten speichern (InternController).
 *
 * Voraussetzung: Teil 1 und Teil 2 sind fertig.
 */
class CreateInternTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('interns.create'))->assertRedirect(route('login'));
    }

    public function test_a_department_head_can_open_the_form(): void
    {
        $this->actingAs(Department::factory()->create()->head)
            ->get(route('interns.create'))
            ->assertOk();
    }

    public function test_a_mentor_cannot_open_the_form(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();

        $this->actingAs($mentor)->get(route('interns.create'))->assertForbidden();
    }

    public function test_a_mentor_cannot_save_an_intern(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();

        $this->actingAs($mentor)
            ->post(route('interns.store'), [
                'first_name' => 'Anna',
                'last_name' => 'Beispiel',
                'internship_type_id' => InternshipType::factory()->create()->id,
                'start_date' => '2026-11-02',
                'internship_duration_id' => InternshipDuration::factory()->create()->id,
                'mentor_id' => $mentor->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('interns', 0);
    }

    public function test_a_department_head_can_save_an_intern(): void
    {
        $department = Department::factory()->create();
        $mentor = User::factory()->for($department)->create();
        $internshipType = InternshipType::factory()->create();
        $twoWeeks = InternshipDuration::factory()->create(['weeks' => 2]);

        $this->actingAs($department->head)
            ->post(route('interns.store'), [
                'first_name' => 'Anna',
                'last_name' => 'Beispiel',
                'internship_type_id' => $internshipType->id,
                'start_date' => '2026-11-02',
                'internship_duration_id' => $twoWeeks->id,
                'tasks' => 'Projekt-Tool',
                'tool' => 'Laravel',
                'mentor_id' => $mentor->id,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Praktikant angelegt.');

        $this->assertDatabaseHas('interns', [
            'first_name' => 'Anna',
            'last_name' => 'Beispiel',
            'internship_type_id' => $internshipType->id,
            'internship_duration_id' => $twoWeeks->id,
            'mentor_id' => $mentor->id,
        ]);
    }

    public function test_the_end_date_is_calculated_from_start_and_duration(): void
    {
        $this->storeIntern(InternshipType::factory()->create(), 2, ['end_date' => '2026-12-31']);

        // 02.11. + 2 Wochen − 1 Tag; ein mitgeschicktes "bis" zählt hier nicht
        $this->assertSame('2026-11-15', Intern::sole()->end_date->toDateString());
    }

    public function test_the_end_date_is_taken_from_the_form_for_an_internship_semester(): void
    {
        $this->storeIntern(InternshipType::factory()->requiringEndDate()->create(), 9, ['end_date' => '2027-01-15']);

        $this->assertSame('2027-01-15', Intern::sole()->end_date->toDateString());
    }

    /**
     * Legt als Abteilungsleiter einen Praktikanten an, der am 02.11.2026 beginnt.
     *
     * @param  array<string, mixed>  $input
     */
    private function storeIntern(InternshipType $internshipType, int $weeks, array $input = []): void
    {
        $department = Department::factory()->create();

        $this->actingAs($department->head)
            ->post(route('interns.store'), [
                'first_name' => 'Anna',
                'last_name' => 'Beispiel',
                'internship_type_id' => $internshipType->id,
                'start_date' => '2026-11-02',
                'internship_duration_id' => InternshipDuration::factory()->create(['weeks' => $weeks])->id,
                'mentor_id' => User::factory()->for($department)->create()->id,
                ...$input,
            ])
            ->assertSessionHasNoErrors();
    }
}
