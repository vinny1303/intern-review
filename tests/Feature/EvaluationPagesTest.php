<?php

namespace Tests\Feature;

use App\Enums\EvaluationRecommendation;
use App\Models\Criterion;
use App\Models\DailyCard;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F3: Übersicht der Bewertung und die Seiten der einzelnen Abschnitte (bisher nur Anzeige).
 */
class EvaluationPagesTest extends TestCase
{
    use RefreshDatabase;

    private const SECTION_ROUTES = [
        'interns.evaluation.calibration',
        'interns.evaluation.observations',
        'interns.evaluation.scores',
        'interns.evaluation.decision',
    ];

    private Department $department;

    private User $mentor;

    private Intern $intern;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::factory()->create();
        $this->mentor = User::factory()->for($this->department)->create();
        $this->intern = Intern::factory()->for($this->mentor, 'mentor')->create(['first_name' => 'Anna', 'last_name' => 'Beispiel']);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('interns.evaluation.show', $this->intern))->assertRedirect(route('login'));
    }

    public function test_the_mentor_sees_the_overview_with_all_sections_and_edit_links(): void
    {
        $response = $this->actingAs($this->mentor)->get(route('interns.evaluation.show', $this->intern));

        $response->assertOk()
            ->assertSee('Bewertung: Anna Beispiel')
            ->assertSeeInOrder(['Kopfdaten', 'Auswertung', 'Eichteil', 'Belegkarte', 'Einzelnoten', 'Entscheidung']);

        foreach (self::SECTION_ROUTES as $route) {
            $response->assertSee(route($route, $this->intern));
        }
    }

    public function test_the_mentor_can_open_every_section(): void
    {
        foreach (self::SECTION_ROUTES as $route) {
            $this->actingAs($this->mentor)->get(route($route, $this->intern))->assertOk();
        }
    }

    public function test_the_department_head_sees_the_overview_but_cannot_edit(): void
    {
        $head = $this->department->head;

        // Die Kopfdaten darf er bearbeiten (F2), die Abschnitte der Bewertung nicht (O3).
        $overview = $this->actingAs($head)
            ->get(route('interns.evaluation.show', $this->intern))
            ->assertOk();

        foreach (self::SECTION_ROUTES as $route) {
            $overview->assertDontSee(route($route, $this->intern));
            $this->actingAs($head)->get(route($route, $this->intern))->assertForbidden();
        }
    }

    public function test_users_of_other_departments_cannot_see_the_evaluation(): void
    {
        $otherDepartment = Department::factory()->create();

        $this->actingAs($otherDepartment->head)
            ->get(route('interns.evaluation.show', $this->intern))
            ->assertForbidden();
    }

    public function test_the_overview_shows_empty_sections_as_not_filled_in(): void
    {
        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.show', $this->intern))
            ->assertSee('noch nicht ausgefüllt')
            ->assertSee('noch nicht entschieden');
    }

    public function test_the_overview_shows_the_state_of_each_section(): void
    {
        $this->seed(CriterionSeeder::class);
        $evaluation = Evaluation::factory()->for($this->intern)->create([
            'found_error_obvious' => true,
            'found_error_edge_case' => true,
            'found_error_illogical' => false,
            'recommendation' => EvaluationRecommendation::Pursue,
            'final_review_date' => '2026-09-25',
        ]);
        $criteria = Criterion::where('is_calculated', false)->take(2)->get();
        Score::factory()->for($evaluation)->for($criteria[0])->create(['grade' => 3]);
        Score::factory()->for($evaluation)->for($criteria[1])->notObserved()->create();
        DailyCard::factory()->for($evaluation)->count(2)->create();
        $maxDailyCards = $this->intern->internshipDuration->maxDailyCards();

        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.show', $this->intern))
            ->assertSee('2 von 3 Fehlern gefunden')
            ->assertSee("2 von {$maxDailyCards} Tageskarten")
            ->assertSee('2 von 15 Kriterien bewertet, davon 1× n.b.')
            ->assertSee('Empfehlung: weiterverfolgen · Endabnahme am 25.09.2026');
    }

    public function test_the_decision_page_does_not_confuse_no_decision_with_the_recommendation_open(): void
    {
        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.decision', $this->intern))
            ->assertSee('<option value="">noch nicht entschieden</option>', false)
            ->assertSeeInOrder(['weiterverfolgen', 'offen', 'nicht weiterverfolgen']);
    }

    public function test_the_scores_page_lists_the_gradable_criteria_by_area(): void
    {
        $this->seed(CriterionSeeder::class);
        Criterion::where('name', 'Sorgfalt')->update(['active' => false]);
        $calculated = Criterion::where('is_calculated', true)->sole();

        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.scores', $this->intern))
            ->assertSeeInOrder(['Fachlich', 'Code-Verständnis', 'Sachlich', 'Nachfragen', 'Persönlich', 'Zusammenarbeit'])
            ->assertDontSee('Sorgfalt')
            ->assertDontSee('name="scores['.$calculated->id.']"', false);
    }

    public function test_the_scores_page_preselects_saved_grades(): void
    {
        $criterion = Criterion::factory()->create();
        $notObservedCriterion = Criterion::factory()->create();
        $evaluation = Evaluation::factory()->for($this->intern)->create();
        Score::factory()->for($evaluation)->for($criterion)->create(['grade' => 3]);
        Score::factory()->for($evaluation)->for($notObservedCriterion)->notObserved()->create();

        $this->actingAs($this->mentor)
            ->get(route('interns.evaluation.scores', $this->intern))
            ->assertSee('name="scores['.$criterion->id.']" value="3" aria-label="'.$criterion->name.': 3" checked', false)
            ->assertSee('name="scores['.$notObservedCriterion->id.']" value="nb" aria-label="'.$notObservedCriterion->name.': n.b." checked', false);
    }

    public function test_the_dashboard_links_to_the_evaluation(): void
    {
        $this->actingAs($this->mentor)
            ->get(route('dashboard'))
            ->assertSee(route('interns.evaluation.show', $this->intern));
    }
}
