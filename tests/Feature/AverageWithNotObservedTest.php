<?php

use App\Enums\CriterionArea;
use App\Models\Criterion;
use App\Models\Department;
use App\Models\Intern;
use App\Models\User;
use Database\Seeders\CriterionSeeder;

it('zählt n.b nicht in den Schnitt fachlich', function () {

    // arrange
    $this->seed(CriterionSeeder::class);
    $mentor = User::factory()->for(Department::factory())->create();
    $intern = Intern::factory()->for($mentor, 'mentor')->create();

    $criterias = Criterion::gradable()->where('area', CriterionArea::Technical)->take(5)->get();
    // act
    // give student scores then and one n.b
    $this->actingAs($mentor)
        ->put(route('interns.evaluation.scores.update', $intern), [
            'scores' => [
                $criterias[0]->id => '4',
                $criterias[1]->id => '3',
                $criterias[2]->id => '3',
                $criterias[3]->id => '2',
                $criterias[4]->id => 'nb',
            ],
        ])
        ->assertSessionHasNoErrors();

    // assert
    // assert if the unobserved counted in the average
    $this->actingAs($mentor)
        ->get(route('interns.evaluation.decision', $intern))
        ->assertSeeInOrder(['Schnitt Fachlich', '3,00']);
});
