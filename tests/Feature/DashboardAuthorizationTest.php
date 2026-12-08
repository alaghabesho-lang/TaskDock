<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_dashboard_without_email_verification(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_dashboard_has_only_one_route_definition(): void
    {
        $routeFile = file_get_contents(base_path('routes/web.php'));

        if ($routeFile === false) {
            $this->fail('Unable to read routes/web.php.');
        }

        $dashboardDefinitions = preg_match_all(
            '~Route::get\(\s*[\'"]/dashboard[\'"]\s*,~',
            $routeFile
        );

        $this->assertSame(1, $dashboardDefinitions);
    }
}
