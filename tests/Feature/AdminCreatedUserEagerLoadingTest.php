<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCreatedUserEagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_users_load_team_projects_eagerly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $userWithProject = $this->createUser($admin);
        $project = Project::create([
            'user_id' => $admin->id,
            'title' => 'Eager loading project',
            'description' => 'Synthetic project membership',
            'status' => 'active',
        ]);
        $project->members()->attach($userWithProject);

        $oneUserSelects = 0;
        $multipleUserSelects = 0;
        $captureQueries = false;
        $selectCount = 0;

        DB::listen(function (QueryExecuted $query) use (&$captureQueries, &$selectCount): void {
            if ($captureQueries && preg_match('/^\s*select\b/i', $query->sql) === 1) {
                $selectCount++;
            }
        });

        $captureQueries = true;
        $oneUserResponse = $this->actingAs($admin)->get(route('adminspace.index'));
        $captureQueries = false;
        $oneUserSelects = $selectCount;

        $additionalUsers = User::factory()->count(3)->create([
            'role' => 'user',
            'created_by' => $admin->id,
        ]);
        $additionalProject = Project::create([
            'user_id' => $admin->id,
            'title' => 'Additional eager loading project',
            'description' => 'Synthetic project membership',
            'status' => 'active',
        ]);
        $additionalProject->members()->attach($additionalUsers->first());

        $selectCount = 0;
        $captureQueries = true;
        $multipleUsersResponse = $this->get(route('adminspace.index'));
        $captureQueries = false;
        $multipleUserSelects = $selectCount;

        $oneUserResponse->assertOk();
        $multipleUsersResponse->assertOk();

        $users = $multipleUsersResponse->viewData('users');
        $this->assertCount(4, $users);
        $this->assertSame(2, $multipleUsersResponse->viewData('usersWithProjects'));
        $this->assertSame(2, $multipleUsersResponse->viewData('usersWithNoProjects'));

        foreach ($users as $user) {
            $this->assertTrue($user->relationLoaded('teamProjects'));
        }

        $this->assertTrue($users->firstWhere('id', $userWithProject->id)
            ->teamProjects
            ->contains('id', $project->id));
        $this->assertTrue($users->firstWhere('id', $additionalUsers->last()->id)
            ->teamProjects
            ->isEmpty());
        $this->assertSame(
            $oneUserSelects,
            $multipleUserSelects,
            'SELECT count should not grow with each additional created user.'
        );
    }

    private function createUser(User $admin): User
    {
        return User::factory()->create([
            'role' => 'user',
            'created_by' => $admin->id,
        ]);
    }
}
