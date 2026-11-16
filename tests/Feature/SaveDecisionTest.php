<?php

namespace Tests\Feature;

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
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
        ])
            ->assertRedirect(route('interns.evaluation.show', $this->intern))
            ->assertSessionHas('status', 'Entscheidung gespeichert.');

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertSame(EvaluationRecommendation::Pursue, $evaluation->recommendation);
        $this->assertSame('Hat den Fehler selbst gefunden.', $evaluation->justification);
    }

    public function test_the_mentor_cannot_set_the_final_review_date(): void
    {
        $this->submit(['recommendation' => 'do_not_pursue', 'justification' => 'Fachlich zu knapp, arbeitet aber sorgfältig.', 'final_review_date' => '2026-09-25'])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->intern->evaluation()->sole()->final_review_date);
    }

    public function test_a_status_sent_along_is_ignored(): void
    {
        // Abschließen und Freigeben gehen nur über die eigenen Knöpfe, nicht über ein mitgeschicktes Feld.
        $this->submit([
            'recommendation' => 'pursue',
            'justification' => 'Hat den Fehler selbst gefunden.',
            'status' => 'approved',
            'submitted_at' => '2026-09-25',
        ])->assertSessionHasNoErrors();

        $evaluation = $this->intern->evaluation()->sole();
        $this->assertSame(EvaluationStatus::InProgress, $evaluation->status);
        $this->assertNull($evaluation->submitted_at);
    }

    public function test_a_recommendation_needs_a_justification(): void
    {
        $this->submit(['recommendation' => 'pursue', 'justification' => ''])
            ->assertSessionHasErrors(['justification' => 'Bitte begründe die Empfehlung, auch wenn sie dem Vorschlag folgt.']);

        $this->submit(['recommendation' => '', 'justification' => ''])->assertSessionHasNoErrors();
    }

    public function test_open_is_saved_as_not_yet_decided(): void
    {
        $this->submit(['recommendation' => 'pursue', 'justification' => 'Hat den Fehler selbst gefunden.']);
        $this->submit(['recommendation' => '', 'justification' => 'Hat den Fehler selbst gefunden.'])->assertSessionHasNoErrors();

        $this->assertNull($this->intern->evaluation()->sole()->recommendation);
    }

    public function test_only_pursue_and_do_not_pursue_are_accepted(): void
    {
        foreach (['maybe', 'open'] as $recommendation) {
            $this->submit(['recommendation' => $recommendation, 'justification' => 'Hat den Fehler selbst gefunden.'])
                ->assertSessionHasErrors(['recommendation' => 'Bitte eine der vorgegebenen Empfehlungen wählen.']);
        }
    }

    public function test_only_the_mentor_can_save(): void
    {
        $this->actingAs($this->mentor->department->head)
            ->put(route('interns.evaluation.decision.update', $this->intern), ['recommendation' => 'pursue'])
            ->assertForbidden();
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
