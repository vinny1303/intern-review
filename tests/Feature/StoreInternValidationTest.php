<?php

namespace Tests\Feature;

use App\Models\Department;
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::factory()->create();
        $this->mentor = User::factory()->for($this->department)->create();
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
            'first_name', 'last_name', 'start_date', 'end_date', 'duration_weeks', 'internship_type_id', 'mentor_id',
        ]);
    }

    public function test_first_and_last_name_may_have_at_most_255_characters(): void
    {
        $this->submit($this->validInput(['first_name' => str_repeat('a', 256)]))->assertSessionHasErrors('first_name');
        $this->submit($this->validInput(['last_name' => str_repeat('a', 256)]))->assertSessionHasErrors('last_name');
    }

    public function test_the_end_date_must_not_be_before_the_start_date(): void
    {
        $this->submit($this->validInput(['start_date' => '2026-11-10', 'end_date' => '2026-11-09']))
            ->assertSessionHasErrors('end_date');
    }

    public function test_the_end_date_may_be_the_start_date(): void
    {
        $this->submit($this->validInput(['start_date' => '2026-11-10', 'end_date' => '2026-11-10']))
            ->assertSessionHasNoErrors();
    }

    public function test_the_duration_must_be_one_of_the_durations_from_the_excel(): void
    {
        foreach ([1, 2, 3, 9] as $weeks) {
            $this->submit($this->validInput(['duration_weeks' => $weeks]))->assertSessionHasNoErrors();
        }

        $this->submit($this->validInput(['duration_weeks' => 4]))->assertSessionHasErrors('duration_weeks');
    }

    public function test_the_internship_type_must_exist(): void
    {
        $this->submit($this->validInput(['internship_type_id' => 999]))->assertSessionHasErrors('internship_type_id');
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
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-13',
            'duration_weeks' => 2,
            'internship_type_id' => InternshipType::factory()->create()->id,
            'tasks' => 'Projekt-Tool',
            'tool' => 'Laravel',
            'mentor_id' => $this->mentor->id,
            ...$overrides,
        ];
    }
}
