<?php

namespace Tests\Feature;

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Milestone;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Database\Seeders\InternshipTypeSeeder;
use Database\Seeders\MilestoneSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_is_a_member_of_the_department_they_lead(): void
    {
        $department = Department::factory()->create();
        $head = $department->head->fresh();

        $this->assertTrue($head->department->is($department));
        $this->assertTrue($head->ledDepartment->is($department));
        $this->assertTrue($department->members->contains($head));
    }

    public function test_only_the_head_of_a_department_is_a_department_head(): void
    {
        $department = Department::factory()->create();
        $member = User::factory()->for($department)->create();

        $this->assertTrue($department->head->isDepartmentHead());
        $this->assertFalse($member->isDepartmentHead());
        $this->assertFalse(User::factory()->create()->isDepartmentHead());
    }

    public function test_the_full_name_joins_first_and_last_name(): void
    {
        $intern = Intern::factory()->create(['first_name' => 'Anna', 'last_name' => 'Beispiel']);

        $this->assertSame('Anna Beispiel', $intern->full_name);
    }

    public function test_the_weeks_count_every_started_week_including_both_days(): void
    {
        $weeks = fn (string $start, string $end): int => Intern::factory()->make(['start_date' => $start, 'end_date' => $end])->weeks();

        $this->assertSame(1, $weeks('2026-11-02', '2026-11-02'));
        $this->assertSame(1, $weeks('2026-11-02', '2026-11-08'));
        // ein Tag in die zweite Woche: angefangen, zählt also mit
        $this->assertSame(2, $weeks('2026-11-02', '2026-11-09'));
        // Montag bis Freitag der Folgewoche, wie die Beispielzeile der Excel
        $this->assertSame(2, $weeks('2026-09-14', '2026-09-25'));
        $this->assertSame(9, $weeks('2026-10-05', '2026-12-06'));
    }

    public function test_the_duration_label_uses_singular_and_plural(): void
    {
        $label = fn (string $end): string => Intern::factory()->make(['start_date' => '2026-11-02', 'end_date' => $end])->durationLabel();

        $this->assertSame('1 Woche', $label('2026-11-06'));
        $this->assertSame('9 Wochen', $label('2027-01-03'));
    }

    public function test_daily_and_weekly_cards_follow_the_weeks(): void
    {
        $intern = fn (string $end): Intern => Intern::factory()->make(['start_date' => '2026-11-02', 'end_date' => $end]);

        // 5 Tageskarten je Woche, höchstens 10, weil es sie nur in Woche 1 und 2 gibt
        $this->assertSame(5, $intern('2026-11-06')->maxDailyCards());
        $this->assertSame(10, $intern('2026-11-13')->maxDailyCards());
        $this->assertSame(10, $intern('2027-01-03')->maxDailyCards());

        // Wochenkarten ab W3 bis zum Ende: bei 3 Wochen nur W3 (O18), bei 9 Wochen W3 bis W9
        $this->assertSame([], $intern('2026-11-13')->weeklyCardWeeks());
        $this->assertSame([3], $intern('2026-11-20')->weeklyCardWeeks());
        $this->assertSame([3, 4, 5, 6, 7, 8, 9], $intern('2027-01-03')->weeklyCardWeeks());
    }

    public function test_the_factory_makes_a_two_week_internship(): void
    {
        $intern = Intern::factory()->create(['start_date' => '2026-09-14']);

        $this->assertSame('2026-09-27', $intern->end_date->toDateString());
        $this->assertSame(2, $intern->weeks());
    }

    public function test_intern_is_linked_to_mentor_internship_type_and_evaluation(): void
    {
        $mentor = User::factory()->create();
        $internshipType = InternshipType::factory()->create();
        $intern = Intern::factory()->for($mentor, 'mentor')->for($internshipType)->create();
        $evaluation = Evaluation::factory()->for($intern)->create();
        Score::factory()->count(2)->for($evaluation)->create();

        $this->assertTrue($intern->mentor->is($mentor));
        $this->assertTrue($intern->internshipType->is($internshipType));
        $this->assertTrue($intern->evaluation->is($evaluation));
        $this->assertCount(2, $intern->evaluation->scores);
        $this->assertTrue($mentor->mentoredInterns->contains($intern));
        $this->assertTrue($internshipType->interns->contains($intern));
    }

    public function test_a_new_evaluation_starts_with_open_answers(): void
    {
        $evaluation = Evaluation::factory()->create();

        foreach ([$evaluation, $evaluation->fresh()] as $loaded) {
            $this->assertNull($loaded->found_error_obvious);
            $this->assertNull($loaded->recommendation);
        }
    }

    public function test_an_intern_can_have_only_one_evaluation(): void
    {
        $intern = Intern::factory()->create();
        Evaluation::factory()->for($intern)->create();

        $this->expectException(QueryException::class);

        Evaluation::factory()->for($intern)->create();
    }

    public function test_an_evaluation_can_grade_each_criterion_only_once(): void
    {
        $evaluation = Evaluation::factory()->create();
        $criterion = Criterion::factory()->create();
        Score::factory()->for($evaluation)->for($criterion)->create();

        $this->expectException(QueryException::class);

        Score::factory()->for($evaluation)->for($criterion)->create();
    }

    public function test_a_criterion_with_scores_cannot_be_deleted(): void
    {
        $score = Score::factory()->create();

        $this->expectException(QueryException::class);

        $score->criterion->delete();
    }

    public function test_an_evaluation_keeps_the_day_each_milestone_was_reached(): void
    {
        $milestones = Milestone::factory()->count(2)->sequence(['code' => 'S2', 'sort_order' => 2], ['code' => 'S1', 'sort_order' => 1])->create();
        $evaluation = Evaluation::factory()->create();
        $evaluation->milestones()->attach([
            $milestones[0]->id => ['reached_on' => '2026-11-11'],
            $milestones[1]->id => ['reached_on' => '2026-11-10'],
        ]);

        $reached = $evaluation->fresh()->milestones;

        // nach S1, S2, … sortiert, der Tag kommt als Datum an (ReachedMilestone)
        $this->assertSame(['S1', 'S2'], $reached->pluck('code')->all());
        $this->assertSame('10.11.2026', $reached->first()->pivot->reached_on->format('d.m.Y'));
        $this->assertTrue($milestones[0]->internshipType->milestones->contains($milestones[0]));
    }

    public function test_an_evaluation_can_reach_each_milestone_only_once(): void
    {
        $evaluation = Evaluation::factory()->create();
        $milestone = Milestone::factory()->create();
        $evaluation->milestones()->attach($milestone, ['reached_on' => '2026-11-10']);

        $this->expectException(QueryException::class);

        $evaluation->milestones()->attach($milestone, ['reached_on' => '2026-11-11']);
    }

    public function test_a_reached_milestone_cannot_be_deleted(): void
    {
        $milestone = Milestone::factory()->create();
        Evaluation::factory()->create()->milestones()->attach($milestone, ['reached_on' => '2026-11-10']);

        $this->expectException(QueryException::class);

        $milestone->delete();
    }

    public function test_deleting_an_intern_deletes_their_evaluation_and_scores(): void
    {
        $score = Score::factory()->create();

        $score->evaluation->milestones()->attach(Milestone::factory()->create(), ['reached_on' => '2026-11-10']);

        $score->evaluation->intern->delete();

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('scores', 0);
        $this->assertDatabaseCount('evaluation_milestone', 0);
        $this->assertDatabaseCount('milestones', 1);
    }

    public function test_reference_data_seeders_create_internship_types_criteria_and_milestones(): void
    {
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class, MilestoneSeeder::class]);

        $this->assertEqualsCanonicalizing(
            ['Azubi-Anwärter', 'Festanstellung / Dual-Studium', 'Praxissemester', 'Schülerpraktikum', 'Orientierung'],
            InternshipType::pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['Schülerpraktikum', 'Orientierung'],
            InternshipType::where('is_graded', false)->pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['Azubi-Anwärter', 'Festanstellung / Dual-Studium', 'Praxissemester'],
            InternshipType::where('has_calibration', true)->pluck('name')->all(),
        );
        $this->assertSame(1, InternshipType::where('name', 'Praxissemester')->sole()->max_not_observed_per_area);
        $this->assertSame(['Praxissemester'], InternshipType::where('has_review_findings', true)->pluck('name')->all());
        $this->assertSame(['Praxissemester' => 4], InternshipType::whereNotNull('min_weekly_cards')->pluck('min_weekly_cards', 'name')->all());
        // Mindestdauer: nur das Praxissemester, 9 Wochen (10, S. 7)
        $this->assertSame(['Praxissemester' => 9], InternshipType::whereNotNull('min_weeks')->pluck('min_weeks', 'name')->all());
        $this->assertSame(
            [
                'Azubi-Anwärter' => InternshipTypeThresholdRule::Apprentice,
                'Festanstellung / Dual-Studium' => InternshipTypeThresholdRule::Employment,
                'Orientierung' => null,
                'Praxissemester' => InternshipTypeThresholdRule::Employment,
                'Schülerpraktikum' => null,
            ],
            InternshipType::orderBy('name')->pluck('threshold_rule', 'name')->all(),
        );

        $this->assertSame(7, Criterion::where('area', CriterionArea::Technical)->count());
        $this->assertSame(5, Criterion::where('area', CriterionArea::WorkHabits)->count());
        $this->assertSame(4, Criterion::where('area', CriterionArea::Personal)->count());
        $this->assertSame(['Prüfblick'], Criterion::where('is_calculated', true)->pluck('name')->all());
        $this->assertEqualsCanonicalizing(
            ['Nachfragen', 'Testverhalten', 'Mentoring-Aufwand', 'Selbstständigkeit', 'Interaktion im Team', 'Eigeninitiative'],
            Criterion::where('based_on_observations', true)->pluck('name')->all(),
        );
        $this->assertEquals(
            [
                'Code-Verständnis' => 'found_own_errors_count',
                'Eigeninitiative' => 'extra_initiative_count',
                'Interaktion im Team' => 'talked_to_colleagues_count',
                'Mentoring-Aufwand' => 'needed_push_count',
                'Nachfragen' => 'asked_unprompted_count',
                'Selbstständigkeit' => 'needed_push_count',
                'Testverhalten' => 'self_tested_count',
            ],
            Criterion::whereNotNull('observation_field')->orderBy('name')->pluck('observation_field', 'name')->all(),
        );

        // Etappen S1 bis S7 aus dem Kurzbogen, die Orientierung vorläufig mit denselben (O41)
        $this->assertSame(
            ['Orientierung' => 7, 'Schülerpraktikum' => 7],
            InternshipType::has('milestones')->withCount('milestones')->orderBy('name')->pluck('milestones_count', 'name')->all(),
        );
        $this->assertSame(
            ['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7'],
            InternshipType::where('name', 'Schülerpraktikum')->sole()->milestones->pluck('code')->all(),
        );
    }

    public function test_area_and_recommendation_are_cast_to_enums(): void
    {
        $criterion = Criterion::factory()->create(['area' => CriterionArea::WorkHabits]);
        $evaluation = Evaluation::factory()->create(['recommendation' => EvaluationRecommendation::DoNotPursue]);

        $this->assertSame(CriterionArea::WorkHabits, $criterion->fresh()->area);
        $this->assertSame('Persönlich', CriterionArea::Personal->label());
        $this->assertSame(EvaluationRecommendation::DoNotPursue, $evaluation->fresh()->recommendation);
        $this->assertSame('nicht weiterverfolgen', EvaluationRecommendation::DoNotPursue->label());
    }

    public function test_reference_data_seeders_can_run_twice(): void
    {
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class, MilestoneSeeder::class]);
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class, MilestoneSeeder::class]);

        $this->assertSame(5, InternshipType::count());
        $this->assertSame(16, Criterion::count());
        $this->assertSame(14, Milestone::count());
    }

    public function test_database_seeder_creates_the_example_from_the_excel(): void
    {
        $this->seed();

        $intern = Intern::where('last_name', 'Praktikant')->sole();

        $this->assertSame('Azubi-Anwärter', $intern->internshipType->name);
        $this->assertSame('14.09.2026 – 25.09.2026', $intern->start_date->format('d.m.Y').' – '.$intern->end_date->format('d.m.Y'));
        $this->assertSame('2 Wochen', $intern->durationLabel());
        $this->assertSame('Entwicklung', $intern->mentor->department->name);
        $this->assertCount(15, $intern->evaluation->scores);
        $this->assertSame(1, $intern->evaluation->scores->where('not_observed', true)->count());
    }

    public function test_database_seeder_spreads_interns_across_mentors_and_departments(): void
    {
        $this->seed();

        // Beispielzeile, Anna und Paula (Praxissemester mit Wochenkarten)
        $this->assertSame(3, User::where('email', 'betreuer@example.com')->sole()->mentoredInterns()->count());
        // Ben und Lena (Schülerpraktikum mit Etappen)
        $this->assertSame(2, User::where('email', 'betreuer2@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(1, User::where('email', 'betreuer.vertrieb@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(2, Department::count());
        $this->assertSame(4, Evaluation::count());
        $this->assertSame(['S1', 'S2', 'S3'], Intern::where('first_name', 'Lena')->sole()->evaluation->milestones->pluck('code')->all());
    }
}
