<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teil 1: Wer darf Praktikanten anlegen? (InternPolicy::create)
 */
class InternPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_department_head_may_create_interns(): void
    {
        $department = Department::factory()->create();

        $this->assertTrue($department->head->can('create', Intern::class));
    }

    public function test_a_mentor_may_not_create_interns(): void
    {
        $mentor = User::factory()->for(Department::factory())->create();
        Intern::factory()->for($mentor, 'mentor')->create();

        $this->assertFalse($mentor->can('create', Intern::class));
    }

    public function test_a_user_without_a_department_may_not_create_interns(): void
    {
        $this->assertFalse(User::factory()->create()->can('create', Intern::class));
    }
}
