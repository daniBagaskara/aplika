<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_super_admin_login_redirects_to_super_admin_dashboard(): void
    {
        $superAdmin = User::factory()->superAdmin()->create([
            'email' => 'sa@aplika.test',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => 'sa@aplika.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('super-admin.dashboard'));
        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_school_user_login_redirects_to_school_dashboard(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);
        $schoolAdmin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create([
            'email' => 'admin@sekolah.test',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@sekolah.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($schoolAdmin);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);
        User::factory()->forSchool($school, UserRole::SchoolAdmin)->create([
            'email' => 'nonaktif@sekolah.test',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'nonaktif@sekolah.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_school_users_cannot_access_super_admin_routes(): void
    {
        $plan = Plan::where('code', Plan::CODE_PREMIUM)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);

        foreach (UserRole::schoolRoles() as $role) {
            $user = User::factory()->forSchool($school, $role)->create();

            $this->actingAs($user)
                ->get('/super-admin')
                ->assertForbidden();

            $this->actingAs($user)
                ->get('/super-admin/schools')
                ->assertForbidden();
        }
    }

    public function test_non_admin_school_roles_cannot_manage_school_users(): void
    {
        $plan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);

        $teacher = User::factory()->forSchool($school, UserRole::Teacher)->create();
        $treasurer = User::factory()->forSchool($school, UserRole::Treasurer)->create();

        $this->actingAs($teacher)->get('/school/users')->assertForbidden();
        $this->actingAs($treasurer)->get('/school/users')->assertForbidden();
    }
}
