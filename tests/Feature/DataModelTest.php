<?php

namespace Tests\Feature;

use App\Enums\CriterionArea;
use App\Enums\EvaluationRecommendation;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\CriterionSeeder;
use Database\Seeders\InternshipTypeSeeder;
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

    public function test_the_duration_is_calculated_in_started_weeks_from_the_dates(): void
    {
        $durationInWeeks = fn (string $start, string $end): int => Intern::factory()
            ->make(['start_date' => $start, 'end_date' => $end])
            ->duration_in_weeks;

        $this->assertSame(1, $durationInWeeks('2026-09-14', '2026-09-18'));
        $this->assertSame(2, $durationInWeeks('2026-09-14', '2026-09-25'));
        $this->assertSame(3, $durationInWeeks('2026-09-14', '2026-10-02'));
        $this->assertSame(9, $durationInWeeks('2026-03-02', '2026-05-01'));
        $this->assertSame(1, $durationInWeeks('2026-09-14', '2026-09-14'));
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

    public function test_a_new_evaluation_starts_with_zero_counts_and_open_answers(): void
    {
        $evaluation = Evaluation::factory()->create();

        foreach ([$evaluation, $evaluation->fresh()] as $loaded) {
            $this->assertSame(0, $loaded->observation_days);
            $this->assertSame(0, $loaded->needed_push_count);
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

    public function test_deleting_an_intern_deletes_their_evaluation_and_scores(): void
    {
        $score = Score::factory()->create();

        $score->evaluation->intern->delete();

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('scores', 0);
    }

    public function test_reference_data_seeders_create_internship_types_and_criteria(): void
    {
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class]);

        $this->assertEqualsCanonicalizing(
            ['Azubi-Anwärter', 'Festanstellung / Dual-Studium'],
            InternshipType::pluck('name')->all(),
        );

        $this->assertSame(7, Criterion::where('area', CriterionArea::Technical)->count());
        $this->assertSame(5, Criterion::where('area', CriterionArea::WorkHabits)->count());
        $this->assertSame(4, Criterion::where('area', CriterionArea::Personal)->count());
        $this->assertSame(['Prüfblick'], Criterion::where('is_calculated', true)->pluck('name')->all());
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
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class]);
        $this->seed([InternshipTypeSeeder::class, CriterionSeeder::class]);

        $this->assertSame(2, InternshipType::count());
        $this->assertSame(16, Criterion::count());
    }

    public function test_database_seeder_creates_the_example_from_the_excel(): void
    {
        $this->seed();

        $intern = Intern::where('last_name', 'Praktikant')->sole();

        $this->assertSame('Azubi-Anwärter', $intern->internshipType->name);
        $this->assertSame('Entwicklung', $intern->mentor->department->name);
        $this->assertCount(15, $intern->evaluation->scores);
        $this->assertSame(1, $intern->evaluation->scores->where('not_observed', true)->count());
    }

    public function test_database_seeder_spreads_interns_across_mentors_and_departments(): void
    {
        $this->seed();

        $this->assertSame(2, User::where('email', 'betreuer@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(1, User::where('email', 'betreuer2@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(1, User::where('email', 'betreuer.vertrieb@example.com')->sole()->mentoredInterns()->count());
        $this->assertSame(2, Department::count());
        $this->assertSame(2, Evaluation::count());
    }
}
