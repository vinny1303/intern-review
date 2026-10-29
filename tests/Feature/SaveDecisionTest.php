<?php

namespace Tests\Feature;

use App\Enums\EvaluationRecommendation;
use App\Models\Department;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F3: Speichern des Abschnitts Entscheidung.
 */
class SaveDecisionTest extends TestCase
{
    use RefreshDatabase;

    private User $mentor;

    private Intern $intern;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mentor = User::factory()->for(Department::factory())->create();
        $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create([
            'start_date' => '2026-09-14',
            'end_date' => '2026-09-25',
        ]);
    }

    public function test_the_decision_is_saved(): void
    {
        $this->submit([
            'recommendation' => 'pursue',
            'justification' => 'Hat den Fehler selbst gefunden.',
            'final_review_date' => '2026-09-25',
        ])
            ->assertRedirect(route('interns.evaluation.show', $this->intern))
            ->assertSessionHas('status', 'Entscheidung gespeichert.');

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertSame(EvaluationRecommendation::Pursue, $evaluation->recommendation);
        $this->assertSame('Hat den Fehler selbst gefunden.', $evaluation->justification);
        $this->assertSame('2026-09-25', $evaluation->final_review_date->toDateString());
    }

    public function test_a_recommendation_can_be_saved_without_final_review(): void
    {
        $this->submit(['recommendation' => 'open', 'justification' => 'Fachlich knapp, arbeitet aber sorgfältig.', 'final_review_date' => ''])
            ->assertSessionHasNoErrors();
    }

    public function test_the_final_review_needs_a_recommendation(): void
    {
        $this->submit(['recommendation' => '', 'final_review_date' => '2026-09-25'])
            ->assertSessionHasErrors(['recommendation' => 'Für die Endabnahme bitte eine Empfehlung wählen.']);
    }

    public function test_the_final_review_cannot_be_before_the_internship_starts(): void
    {
        $this->submit(['recommendation' => 'pursue', 'final_review_date' => '2026-09-13'])
            ->assertSessionHasErrors(['final_review_date' => 'Die Endabnahme kann nicht vor dem Beginn des Praktikums liegen.']);

        $this->submit(['recommendation' => 'pursue', 'justification' => 'Passt.', 'final_review_date' => '2026-09-14'])->assertSessionHasNoErrors();
    }

    public function test_a_recommendation_needs_a_justification(): void
    {
        $this->submit(['recommendation' => 'pursue', 'justification' => ''])
            ->assertSessionHasErrors(['justification' => 'Bitte begründe die Empfehlung, auch wenn sie dem Vorschlag folgt.']);

        $this->submit(['recommendation' => '', 'justification' => ''])->assertSessionHasNoErrors();
    }

    public function test_only_the_three_recommendations_are_accepted(): void
    {
        $this->submit(['recommendation' => 'maybe'])->assertSessionHasErrors('recommendation');
    }

    public function test_only_the_mentor_can_save(): void
    {
        $this->actingAs($this->mentor->department->head)
            ->put(route('interns.evaluation.decision.update', $this->intern), ['recommendation' => 'pursue'])
            ->assertForbidden();
    }

    public function test_the_dashboard_shows_the_evaluation_as_finished_after_the_final_review(): void
    {
        $this->submit(['recommendation' => 'pursue', 'justification' => 'Passt.', 'final_review_date' => '2026-09-25']);

        $this->actingAs($this->mentor)
            ->get(route('dashboard'))
            ->assertSee('abgeschlossen am 25.09.2026');
    }

    /**
     * Schickt die Entscheidung als Betreuer ab.
     *
     * @param  array<string, mixed>  $input
     */
    private function submit(array $input): TestResponse
    {
        return $this->actingAs($this->mentor)->put(route('interns.evaluation.decision.update', $this->intern), $input);
    }
}
