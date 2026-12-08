<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use ArrayObject;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskListEagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_index_eager_loads_project_and_assignee_with_a_fixed_query_count(): void
    {
        [$admin] = $this->createTaskListData();
        $queries = $this->listenForSelectQueries();

        $response = $this->actingAs($admin)
            ->get(route('tasks.index'));

        $response->assertOk();
        $tasks = $response->viewData('tasks');

        foreach ($tasks as $task) {
            $this->assertTrue($task->relationLoaded('project'));
            $this->assertTrue($task->relationLoaded('assignee'));
        }

        $this->assertCount(3, $queries);
    }

    public function test_my_tasks_eager_loads_project_with_a_fixed_query_count(): void
    {
        [, $assignee] = $this->createTaskListData();
        $queries = $this->listenForSelectQueries();

        $response = $this->actingAs($assignee)
            ->get(route('tasks.mytasks'));

        $response->assertOk();
        $tasks = $response->viewData('tasks');

        foreach ($tasks as $task) {
            $this->assertTrue($task->relationLoaded('project'));
        }

        $this->assertCount(2, $queries);
    }

    private function createTaskListData(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $assignee = User::factory()->create(['role' => 'user']);
        $project = Project::create([
            'user_id' => $admin->id,
            'title' => 'Query count project',
            'description' => 'Synthetic data for query-count tests',
            'status' => 'active',
        ]);

        for ($index = 1; $index <= 3; $index++) {
            Task::create([
                'project_id' => $project->id,
                'assigned_to' => $assignee->id,
                'title' => "Query count task {$index}",
                'description' => null,
                'priority' => 'medium',
                'status' => 'pending',
                'due_date' => null,
                'created_by' => $admin->id,
            ]);
        }

        return [$admin, $assignee];
    }

    private function listenForSelectQueries(): ArrayObject
    {
        $queries = new ArrayObject();

        DB::listen(function (QueryExecuted $query) use ($queries): void {
            if (preg_match('/^\s*select\b/i', $query->sql) === 1) {
                $queries->append($query->sql);
            }
        });

        return $queries;
    }
}
