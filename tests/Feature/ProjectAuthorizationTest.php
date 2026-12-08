<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_project_edit_or_update_routes(): void
    {
        $project = $this->createProject($this->createAdmin());

        $this->get(route('projects.edit', $project))
            ->assertRedirect(route('login'));

        $this->put(route('projects.update', $project), $this->validProjectData())
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_users_cannot_access_project_edit_or_update_routes(): void
    {
        $project = $this->createProject($this->createAdmin());
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->from(route('projects.index'))
            ->get(route('projects.edit', $project))
            ->assertRedirect(route('projects.index'));

        $this->actingAs($user)
            ->from(route('projects.index'))
            ->put(route('projects.update', $project), $this->validProjectData())
            ->assertRedirect(route('projects.index'));
    }

    public function test_admin_can_edit_and_update_their_own_project(): void
    {
        $admin = $this->createAdmin();
        $project = $this->createProject($admin);

        $this->actingAs($admin)
            ->get(route('projects.edit', $project))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('projects.update', $project), $this->validProjectData([
                'title' => 'Updated project',
            ]))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $admin->id,
            'title' => 'Updated project',
        ]);
    }

    public function test_admin_cannot_edit_or_update_another_admins_project(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $project = $this->createProject($otherAdmin);

        $this->actingAs($admin)
            ->get(route('projects.edit', $project))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('projects.update', $project), $this->validProjectData([
                'title' => 'Unauthorized update',
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $otherAdmin->id,
            'title' => $project->title,
        ]);
    }

    public function test_updating_a_project_does_not_change_its_owner(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $project = $this->createProject($admin);

        $this->actingAs($admin)
            ->put(route('projects.update', $project), $this->validProjectData([
                'user_id' => $otherAdmin->id,
            ]))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $admin->id,
        ]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createProject(User $owner): Project
    {
        return Project::create([
            'user_id' => $owner->id,
            'title' => 'Test project',
            'description' => 'Project authorization test',
            'status' => 'active',
        ]);
    }

    private function validProjectData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Test project update',
            'description' => 'Updated description',
            'status' => 'active',
        ], $overrides);
    }
}
