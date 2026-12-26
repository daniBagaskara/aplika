<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_landing_page_contains_seo_metadata_structured_data_and_live_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('https://aplika-indonesia.web.id/', false);
        $response->assertSee('property="og:image"', false);
        $response->assertSee('og-aplika.jpg', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('SoftwareApplication', false);
        $response->assertSee('FAQPage', false);
        $response->assertSee('199.000');
        $response->assertSee('399.000');
        $response->assertSee('799.000');
        $response->assertSee('https://wa.me/6288980043860', false);
        $response->assertSee(route('login'), false);
    }

    public function test_sitemap_xml_returns_valid_xml_with_root_url(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
        $response->assertSee('<loc>https://aplika-indonesia.web.id/</loc>', false);
    }

    public function test_authenticated_school_admin_visiting_root_redirects_to_dashboard(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);
        $user = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_super_admin_visiting_root_redirects_to_super_admin_dashboard(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_authenticated_student_visiting_root_redirects_to_student_dashboard(): void
    {
        $plan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $plan->id]);
        $student = User::factory()->forSchool($school, UserRole::Student)->create();

        $this->actingAs($student)
            ->get('/')
            ->assertRedirect(route('student.dashboard'));
    }
}
