<?php

use App\Enums\CriterionArea;
use App\Enums\EvaluationThreshold;
use App\Enums\InternshipTypeThresholdRule;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Intern;
use App\Models\InternshipType;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

it('wendet bei denselben Noten die Schwellenregel der Zielgruppe an', function (
    InternshipTypeThresholdRule $rule, EvaluationThreshold $expected
) {

    // arrange
    $this->seed(CriterionSeeder::class);
    $mentor = User::factory()->for(Department::factory())->create();
    $intern = Intern::factory()
        ->for($mentor, 'mentor')
        ->for(InternshipType::factory()->create(['threshold_rule' => $rule]))
        ->create();

    // act
    $scores = Criterion::gradable()
        ->where('area', CriterionArea::Technical)
        ->get()
        ->mapWithKeys(fn (Criterion $criterion) => [$criterion->id => '3'])
        ->all();

    $this->actingAs($mentor)
        ->put(route('interns.evaluation.scores.update', $intern), ['scores' => $scores])
        ->assertSessionHasNoErrors();

    // assert
    expect($intern->fresh()->evaluationResult()->threshold())->toBe($expected);
})->with([
    'Azubi-Anwärter' => [InternshipTypeThresholdRule::Apprentice,
        EvaluationThreshold::Met],
    'Festanstellung' => [InternshipTypeThresholdRule::Employment,
        EvaluationThreshold::NotMet],
]);
