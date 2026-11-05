<?php

namespace Tests\Feature;

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipDuration;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Database\Seeders\InternshipDurationSeeder;
use Database\Seeders\InternshipTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_the_last_day_is_the_start_plus_the_duration_minus_one_day(): void
    {
        $lastDay = fn (int $weeks, string $start): string => InternshipDuration::factory()
            ->make(['weeks' => $weeks])
            ->lastDayFrom(Carbon::parse($start))
            ->toDateString();

        $this->assertSame('2026-09-20', $lastDay(1, '2026-09-14'));
        $this->assertSame('2026-09-27', $lastDay(2, '2026-09-14'));
        $this->assertSame('2026-09-22', $lastDay(1, '2026-09-16'));
        $this->assertSame('2026-05-03', $lastDay(9, '2026-03-02'));
    }

    public function test_the_duration_label_uses_singular_and_plural(): void
    {
        $this->assertSame('1 Woche', InternshipDuration::factory()->make(['weeks' => 1])->label);
        $this->assertSame('9 Wochen', InternshipDuration::factory()->make(['weeks' => 9])->label);
    }

    public function test_the_factory_end_date_matches_the_duration(): void
    {
        $intern = Intern::factory()
            ->for(InternshipDuration::factory()->state(['weeks' => 2]))
            ->create(['start_date' => '2026-09-14']);

        $this->assertSame('2026-09-27', $intern->end_date->toDateString());
    }

    public function test_intern_is_linked_to_mentor_internship_type_and_evaluation(): void
    {
        $mentor = User::factory()->create();
        $internshipType = InternshipType::factory()->create();
        $duration = InternshipDuration::factory()->create();
        $intern = Intern::factory()->for($mentor, 'mentor')->for($internshipType)->for($duration)->create();
        $evaluation = Evaluation::factory()->for($intern)->create();
        Score::factory()->count(2)->for($evaluation)->create();

        $this->assertTrue($intern->mentor->is($mentor));
        $this->assertTrue($intern->internshipType->is($internshipType));
        $this->assertTrue($intern->internshipDuration->is($duration));
        $this->assertTrue($intern->evaluation->is($evaluation));
        $this->assertCount(2, $intern->evaluation->scores);
        $this->assertTrue($mentor->mentoredInterns->contains($intern));
        $this->assertTrue($internshipType->interns->contains($intern));
        $this->assertTrue($duration->interns->contains($intern));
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

    public function test_a_duration_with_interns_cannot_be_deleted(): void
    {
        $intern = Intern::factory()->create();

        $this->expectException(QueryException::class);

        $intern->internshipDuration->delete();
    }

    public function test_deleting_an_intern_deletes_their_evaluation_and_scores(): void
    {
        $score = Score::factory()->create();

        $score->evaluation->intern->delete();

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('scores', 0);
    }

    public function test_reference_data_seeders_create_internship_types_durations_and_criteria(): void
    {
        $this->seed([InternshipTypeSeeder::class, InternshipDurationSeeder::class, CriterionSeeder::class]);

        $this->assertEqualsCanonicalizing(
            ['Azubi-Anwärter', 'Festanstellung / Dual-Studium', 'Praxissemester', 'Schülerpraktikum', 'Orientierung'],
            InternshipType::pluck('name')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['Schülerpraktikum', 'Orientierung'],
            InternshipType::where('is_graded', false)->pluck('name')->all(),
        );
        $this->assertSame(['Praxissemester'], InternshipType::where('requires_end_date', true)->pluck('name')->all());
        $this->assertEqualsCanonicalizing(
            ['Azubi-Anwärter', 'Festanstellung / Dual-Studium', 'Praxissemester'],
            InternshipType::where('has_calibration', true)->pluck('name')->all(),
        );
        $this->assertSame(1, InternshipType::where('name', 'Praxissemester')->sole()->max_not_observed_per_area);
        $this->assertSame(['Praxissemester'], InternshipType::where('has_review_findings', true)->pluck('name')->all());
        $this->assertSame(['Praxissemester' => 4], InternshipType::whereNotNull('min_weekly_cards')->pluck('min_weekly_cards', 'name')->all());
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
        $this->assertSame([1, 2, 3, 9], InternshipDuration::orderBy('weeks')->pluck('weeks')->all());
        // Wochenkarten ab W3 bis zum Ende: bei 3 Wochen nur W3 (O18), bei 9 Wochen W3 bis W9
        $this->assertSame(
            [1 => [], 2 => [], 3 => [3], 9 => [3, 4, 5, 6, 7, 8, 9]],
            InternshipDuration::orderBy('weeks')->get()->mapWithKeys(fn (InternshipDuration $duration) => [$duration->weeks => $duration->weeklyCardWeeks()])->all(),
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
        $this->seed([InternshipTypeSeeder::class, InternshipDurationSeeder::class, CriterionSeeder::class]);
        $this->seed([InternshipTypeSeeder::class, InternshipDurationSeeder::class, CriterionSeeder::class]);

        $this->assertSame(5, InternshipType::count());
        $this->assertSame(4, InternshipDuration::count());
        $this->assertSame(16, Criterion::count());
    }

    public function test_database_seeder_creates_the_example_from_the_excel(): void
    {
        $this->seed();

        $intern = Intern::where('last_name', 'Praktikant')->sole();

        $this->assertSame('Azubi-Anwärter', $intern->internshipType->name);
        $this->assertSame('2 Wochen', $intern->internshipDuration->label);
        $this->assertSame('Entwicklung', $intern->mentor->department->name);
        $this->assertCount(15, $intern->evaluation->scores);
        $this->assertSame(1, $intern->evaluation->scores->where('not_observed', true)->count());
    }

    public function test_database_seeder_spreads_interns_across_mentors_and_departments(): void
    {
        $this->seed();

        // Beispielzeile, Anna und Paula (Praxissemester mit Wochenkarten)
        $this->assertSame(3, User::where('email', 'betreuer@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(1, User::where('email', 'betreuer2@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(1, User::where('email', 'betreuer.vertrieb@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(2, Department::count());
        $this->assertSame(3, Evaluation::count());
    }
}
