<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Teil 2: Welche Eingaben sind beim Anlegen erlaubt? (StoreInternRequest::rules)
 *
 * Voraussetzung: Teil 1 ist fertig, sonst bekommt auch der Abteilungsleiter "403".
 */
class StoreInternValidationTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private User $mentor;

    private InternshipDuration $twoWeeks;

    private InternshipDuration $nineWeeks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::factory()->create();
        $this->mentor = User::factory()->for($this->department)->create();
        $this->twoWeeks = InternshipDuration::factory()->create(['weeks' => 2]);
        $this->nineWeeks = InternshipDuration::factory()->create(['weeks' => 9]);
    }

    public function test_valid_input_is_accepted(): void
    {
        $this->submit($this->validInput())->assertSessionHasNoErrors();
    }

    public function test_tasks_and_tool_are_optional(): void
    {
        $this->submit($this->validInput(['tasks' => '', 'tool' => '']))->assertSessionHasNoErrors();
    }

    public function test_required_fields_must_be_filled_in(): void
    {
        $this->submit([])->assertSessionHasErrors([
            'first_name', 'last_name', 'internship_type_id', 'start_date', 'internship_duration_id', 'mentor_id',
        ]);
    }

    public function test_the_end_date_is_not_needed_for_most_internship_types(): void
    {
        $this->submit($this->validInput())->assertSessionDoesntHaveErrors('end_date');
    }

    public function test_first_and_last_name_may_have_at_most_255_characters(): void
    {
        $this->submit($this->validInput(['first_name' => str_repeat('a', 256)]))->assertSessionHasErrors('first_name');
        $this->submit($this->validInput(['last_name' => str_repeat('a', 256)]))->assertSessionHasErrors('last_name');
    }

    public function test_an_end_date_for_other_internship_types_is_ignored(): void
    {
        $this->submit($this->validInput(['end_date' => 'kein Datum']))->assertSessionHasNoErrors();
    }

    public function test_the_internship_type_must_exist(): void
    {
        $this->submit($this->validInput(['internship_type_id' => 999]))->assertSessionHasErrors('internship_type_id');
    }

    public function test_the_duration_must_exist(): void
    {
        $this->submit($this->validInput(['internship_duration_id' => 999]))->assertSessionHasErrors('internship_duration_id');
    }

    public function test_internship_types_with_own_end_date_require_it(): void
    {
        $this->submit($this->validInternshipSemesterInput(['end_date' => '']))
            ->assertSessionHasErrors(['end_date' => 'Bitte das Enddatum eingeben.']);
    }

    public function test_the_own_end_date_must_not_be_before_the_end_of_the_duration(): void
    {
        // 02.11. + 9 Wochen − 1 Tag = 03.01.
        $this->submit($this->validInternshipSemesterInput(['end_date' => '2027-01-02']))
            ->assertSessionHasErrors(['end_date' => 'Das Enddatum darf nicht vor dem Ende der Dauer liegen (frühestens 03.01.2027).']);
    }

    public function test_the_own_end_date_may_be_the_end_of_the_duration_or_later(): void
    {
        $this->submit($this->validInternshipSemesterInput(['end_date' => '2027-01-03']))->assertSessionHasNoErrors();
        $this->submit($this->validInternshipSemesterInput(['end_date' => '2027-02-15']))->assertSessionHasNoErrors();
    }

    public function test_the_own_end_date_must_not_be_before_the_start_date(): void
    {
        $this->submit($this->validInternshipSemesterInput(['end_date' => '2026-11-01']))
            ->assertSessionHasErrors(['end_date' => 'Das Enddatum darf nicht vor dem Startdatum liegen.']);
    }

    public function test_the_mentor_must_belong_to_the_department_of_the_head(): void
    {
        $mentorOfOtherDepartment = User::factory()->for(Department::factory())->create();

        $this->submit($this->validInput(['mentor_id' => $mentorOfOtherDepartment->id]))
            ->assertSessionHasErrors('mentor_id');
    }

    public function test_the_head_cannot_choose_themselves_as_mentor(): void
    {
        $this->submit($this->validInput(['mentor_id' => $this->department->head->id]))
            ->assertSessionHasErrors('mentor_id');
    }

    /**
     * Schickt das Formular als Abteilungsleiter ab.
     *
     * @param  array<string, mixed>  $input
     */
    private function submit(array $input): TestResponse
    {
        return $this->actingAs($this->department->head)->post(route('interns.store'), $input);
    }

    /**
     * Gültige Eingaben, einzelne Felder lassen sich überschreiben.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return [
            'first_name' => 'Anna',
            'last_name' => 'Beispiel',
            'internship_type_id' => InternshipType::factory()->create()->id,
            'start_date' => '2026-11-02',
            'internship_duration_id' => $this->twoWeeks->id,
            'tasks' => 'Projekt-Tool',
            'tool' => 'Laravel',
            'mentor_id' => $this->mentor->id,
            ...$overrides,
        ];
    }

    /**
     * Gültige Eingaben für ein Praxissemester (9 Wochen, "bis" wird eingetragen).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInternshipSemesterInput(array $overrides = []): array
    {
        return $this->validInput([
            'internship_type_id' => InternshipType::factory()->requiringEndDate()->create()->id,
            'internship_duration_id' => $this->nineWeeks->id,
            'end_date' => '2027-01-15',
            ...$overrides,
        ]);
    }
}
