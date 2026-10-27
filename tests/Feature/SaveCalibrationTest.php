<?php

namespace Tests\Feature;

use App\Enums\EvaluationRecommendation;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F3: Speichern des Abschnitts Eichteil.
 */
class SaveCalibrationTest extends TestCase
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

    public function test_the_first_save_creates_the_evaluation(): void
    {
        $this->actingAs($this->mentor)
            ->put(route('interns.evaluation.calibration.update', $this->intern), [
                'found_error_obvious' => '1',
                'found_error_edge_case' => '0',
                'found_error_illogical' => '',
            ])
            ->assertRedirect(route('interns.evaluation.show', $this->intern))
            ->assertSessionHas('status', 'Eichteil gespeichert.');

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertTrue($evaluation->found_error_obvious);
        $this->assertFalse($evaluation->found_error_edge_case);
        $this->assertNull($evaluation->found_error_illogical);
    }

    public function test_saving_again_updates_the_existing_evaluation(): void
    {
        Evaluation::factory()->for($this->intern)->create(['found_error_obvious' => false, 'recommendation' => EvaluationRecommendation::Pursue]);

        $this->actingAs($this->mentor)
            ->put(route('interns.evaluation.calibration.update', $this->intern), ['found_error_obvious' => '1']);

        $this->assertDatabaseCount('evaluations', 1);
        $this->assertTrue($this->intern->evaluation->found_error_obvious);
        $this->assertSame(EvaluationRecommendation::Pursue, $this->intern->evaluation->recommendation);
    }

    public function test_only_yes_no_or_empty_is_accepted(): void
    {
        $this->actingAs($this->mentor)
            ->put(route('interns.evaluation.calibration.update', $this->intern), ['found_error_obvious' => 'vielleicht'])
            ->assertSessionHasErrors('found_error_obvious');
    }

    public function test_only_the_mentor_can_save(): void
    {
        $head = $this->mentor->department->head;

        $this->actingAs($head)
            ->put(route('interns.evaluation.calibration.update', $this->intern), ['found_error_obvious' => '1'])
            ->assertForbidden();

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_the_overview_shows_the_saved_state(): void
    {
        $this->actingAs($this->mentor)
            ->followingRedirects()
            ->put(route('interns.evaluation.calibration.update', $this->intern), [
                'found_error_obvious' => '1',
                'found_error_edge_case' => '1',
                'found_error_illogical' => '0',
            ])
            ->assertSee('Eichteil gespeichert.')
            ->assertSee('2 von 3 Fehlern gefunden');
    }
}
