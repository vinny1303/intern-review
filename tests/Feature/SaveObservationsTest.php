<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F3: Speichern des Abschnitts Belegkarte.
 */
class SaveObservationsTest extends TestCase
{
    use RefreshDatabase;

    private User $mentor;

    private Intern $intern;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mentor = User::factory()->for(Department::factory())->create();
        $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
    }

    public function test_the_observation_card_is_saved(): void
    {
        $this->submit([
            'observation_days' => 10,
            'asked_unprompted_count' => 4,
            'self_tested_count' => 6,
            'needed_push_count' => 1,
            'talked_to_colleagues_count' => 3,
            'found_own_errors_count' => 2,
            'extra_initiative_count' => 2,
        ])
            ->assertRedirect(route('interns.evaluation.show', $this->intern))
            ->assertSessionHas('status', 'Belegkarte gespeichert.');

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertSame(10, $evaluation->observation_days);
        $this->assertSame(6, $evaluation->self_tested_count);
    }

    public function test_empty_fields_are_saved_as_zero(): void
    {
        $this->submit(['observation_days' => '', 'asked_unprompted_count' => ''])->assertSessionHasNoErrors();

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertSame(0, $evaluation->observation_days);
        $this->assertSame(0, $evaluation->asked_unprompted_count);
    }

    public function test_zero_counts_need_no_observation_days(): void
    {
        $this->submit(['observation_days' => 0, 'needed_push_count' => 0])->assertSessionHasNoErrors();
        $this->submit(['observation_days' => '', 'needed_push_count' => 0])->assertSessionHasNoErrors();
    }

    public function test_counting_something_requires_at_least_one_observation_day(): void
    {
        $message = 'Sobald etwas gezählt ist, bitte die Beobachtungstage eintragen (mindestens 1).';

        $this->submit(['observation_days' => 0, 'needed_push_count' => 15])->assertSessionHasErrors(['observation_days' => $message]);
        $this->submit(['observation_days' => '', 'asked_unprompted_count' => 2])->assertSessionHasErrors(['observation_days' => $message]);
        $this->submit(['observation_days' => 10, 'needed_push_count' => 15])->assertSessionHasNoErrors();
    }

    public function test_te_may_not_be_larger_than_the_observation_days(): void
    {
        $this->submit(['observation_days' => 5, 'self_tested_count' => 6])
            ->assertSessionHasErrors(['self_tested_count' => 'TE kann höchstens so groß sein wie die Beobachtungstage.']);

        $this->submit(['observation_days' => 5, 'self_tested_count' => 5])->assertSessionHasNoErrors();
    }

    public function test_other_counts_may_be_larger_than_the_observation_days(): void
    {
        $this->submit(['observation_days' => 5, 'asked_unprompted_count' => 12])->assertSessionHasNoErrors();
    }

    public function test_negative_and_fractional_numbers_are_rejected(): void
    {
        $this->submit(['observation_days' => -1])->assertSessionHasErrors('observation_days');
        $this->submit(['observation_days' => 5, 'asked_unprompted_count' => 1.5])->assertSessionHasErrors('asked_unprompted_count');
    }

    public function test_the_form_starts_with_zero(): void
    {
        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.observations', $this->intern))
            ->assertSee('name="observation_days" min="0" max="255" value="0"', false);
    }

    public function test_only_the_mentor_can_save(): void
    {
        $this->actingAs($this->mentor->department->head)
            ->put(route('interns.evaluation.observations.update', $this->intern), ['observation_days' => 10])
            ->assertForbidden();
    }

    /**
     * Schickt die Belegkarte als Betreuer ab.
     *
     * @param  array<string, mixed>  $input
     */
    private function submit(array $input): TestResponse
    {
        return $this->actingAs($this->mentor)->put(route('interns.evaluation.observations.update', $this->intern), $input);
    }
}
