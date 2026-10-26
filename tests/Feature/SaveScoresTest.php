<?php

namespace Tests\Feature;

use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F3: Speichern des Abschnitts Einzelnoten.
 */
class SaveScoresTest extends TestCase
{
    use RefreshDatabase;

    private User $mentor;

    private Intern $intern;

    private Criterion $codeUnderstanding;

    private Criterion $teamwork;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CriterionSeeder::class);
        $this->mentor = User::factory()->for(Department::factory())->create();
        $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create();
        $this->codeUnderstanding = Criterion::where('name', 'Code-Verständnis')->sole();
        $this->teamwork = Criterion::where('name', 'Zusammenarbeit')->sole();
    }

    public function test_grades_and_not_observed_are_saved(): void
    {
        $this->submit([$this->codeUnderstanding->id => '3', $this->teamwork->id => 'nb'])
            ->assertRedirect(route('interns.evaluation.show', $this->intern))
            ->assertSessionHas('status', 'Einzelnoten gespeichert.');

        $scores = $this->intern->evaluation->scores->keyBy('criterion_id');
        $this->assertSame(3, $scores[$this->codeUnderstanding->id]->grade);
        $this->assertFalse($scores[$this->codeUnderstanding->id]->not_observed);
        $this->assertNull($scores[$this->teamwork->id]->grade);
        $this->assertTrue($scores[$this->teamwork->id]->not_observed);
    }

    public function test_saving_again_changes_the_grade_instead_of_adding_one(): void
    {
        $this->submit([$this->codeUnderstanding->id => '3']);
        $this->submit([$this->codeUnderstanding->id => '4']);

        $this->assertDatabaseCount('scores', 1);
        $this->assertSame(4, Score::sole()->grade);
    }

    public function test_choosing_open_removes_an_existing_grade(): void
    {
        $evaluation = Evaluation::factory()->for($this->intern)->create();
        Score::factory()->for($evaluation)->for($this->codeUnderstanding)->create(['grade' => 2]);

        $this->submit([$this->codeUnderstanding->id => ''])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('scores', 0);
    }

    public function test_only_one_to_four_or_not_observed_is_accepted(): void
    {
        $this->submit([$this->codeUnderstanding->id => '5'])->assertSessionHasErrors("scores.{$this->codeUnderstanding->id}");

        $this->assertDatabaseCount('scores', 0);
    }

    public function test_calculated_criteria_without_calibration_and_inactive_criteria_cannot_be_graded(): void
    {
        $this->intern->internshipType->update(['has_calibration' => false]);
        $calculated = Criterion::where('is_calculated', true)->sole();
        $inactive = Criterion::factory()->inactive()->create();

        $this->submit([$calculated->id => '3'])->assertSessionHasErrors('scores');
        $this->submit([$inactive->id => '3'])->assertSessionHasErrors('scores');

        $this->assertDatabaseCount('scores', 0);
    }

    public function test_only_the_mentor_can_save(): void
    {
        $this->actingAs($this->mentor->department->head)
            ->put(route('interns.evaluation.scores.update', $this->intern), ['scores' => [$this->codeUnderstanding->id => '3']])
            ->assertForbidden();
    }

    public function test_the_overview_shows_the_saved_state(): void
    {
        $this->actingAs($this->mentor)
            ->followingRedirects()
            ->put(route('interns.evaluation.scores.update', $this->intern), [
                'scores' => [$this->codeUnderstanding->id => '3', $this->teamwork->id => 'nb'],
            ])
            ->assertSee('2 von 15 Kriterien bewertet, davon 1× n.b.');
    }

    /**
     * Schickt die Einzelnoten als Betreuer ab.
     *
     * @param  array<int, string>  $scores  Kriterium-ID => Wert
     */
    private function submit(array $scores): TestResponse
    {
        return $this->actingAs($this->mentor)
            ->put(route('interns.evaluation.scores.update', $this->intern), ['scores' => $scores]);
    }
}
