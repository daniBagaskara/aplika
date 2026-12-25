<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\SchoolStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_trial_and_active_schools_can_access_operational_pages(): void
    {
        $plan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();

        $trialSchool = School::factory()->trial(14)->create(['plan_id' => $plan->id]);
        $trialAdmin = User::factory()->forSchool($trialSchool, UserRole::SchoolAdmin)->create();

        $activeSchool = School::factory()->create([
            'plan_id' => $plan->id,
            'status' => SchoolStatus::Active,
            'subscription_ends_at' => now()->addMonths(3),
        ]);
        $activeAdmin = User::factory()->forSchool($activeSchool, UserRole::SchoolAdmin)->create();

        $this->actingAs($trialAdmin)->get(route('dashboard'))->assertOk();
        $this->actingAs($trialAdmin)->get(route('school.finance.index'))->assertOk();

        $this->actingAs($activeAdmin)->get(route('dashboard'))->assertOk();
        $this->actingAs($activeAdmin)->get(route('school.inventory.index'))->assertOk();
    }

    public function test_expired_and_suspended_schools_are_redirected_to_locked_page_while_preserving_data(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $expiredSchool = School::factory()->expired()->create(['plan_id' => $plan->id]);
        $expiredAdmin = User::factory()->forSchool($expiredSchool, UserRole::SchoolAdmin)->create();
        $existingStudent = Student::factory()->create([
            'school_id' => $expiredSchool->id,
            'full_name' => 'Siswa Aman Tersimpan',
        ]);

        // Operational access & data mutation are redirected to subscription.locked
        $this->actingAs($expiredAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('subscription.locked'));

        $this->actingAs($expiredAdmin)
            ->post(route('school.students.store'), [
                'nis' => '8888',
                'full_name' => 'Tidak Boleh Masuk Saat Expired',
                'gender' => 'L',
            ])
            ->assertRedirect(route('subscription.locked'));

        // Locked page renders clearly and existing school data remains completely intact
        $this->actingAs($expiredAdmin)
            ->get(route('subscription.locked'))
            ->assertOk()
            ->assertSee('Data Sekolah Tetap Tersimpan Aman');

        $this->assertDatabaseHas('students', ['id' => $existingStudent->id, 'full_name' => 'Siswa Aman Tersimpan']);
        $this->assertDatabaseMissing('students', ['nis' => '8888']);

        // Suspended school is also locked
        $suspendedSchool = School::factory()->suspended()->create(['plan_id' => $plan->id]);
        $suspendedAdmin = User::factory()->forSchool($suspendedSchool, UserRole::SchoolAdmin)->create();

        $this->actingAs($suspendedAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('subscription.locked'));
    }

    public function test_marking_invoice_paid_extends_subscription_and_reactivates_expired_school(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();

        $school = School::factory()->expired()->create([
            'plan_id' => $basicPlan->id,
            'subscription_ends_at' => now()->subDays(5),
        ]);
        $schoolAdmin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        // Super Admin creates a Semester (6-month) upgrade/renewal invoice to Pro
        $this->actingAs($superAdmin)->post(route('super-admin.invoices.store'), [
            'school_id' => $school->id,
            'plan_id' => $proPlan->id,
            'billing_cycle' => BillingCycle::Semester->value,
            'notes' => 'Perpanjangan & Upgrade ke Paket Pro 1 Semester',
        ])->assertRedirect(route('super-admin.invoices.index'));

        $invoice = Invoice::withoutSchoolScope()->where('school_id', $school->id)->firstOrFail();
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);

        // Super Admin marks invoice as paid
        $this->actingAs($superAdmin)
            ->patch(route('super-admin.invoices.mark-paid', $invoice))
            ->assertRedirect();

        $invoice->refresh();
        $school->refresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame(SchoolStatus::Active, $school->status);
        $this->assertSame($proPlan->id, $school->plan_id);
        $this->assertNotNull($school->subscription_ends_at);
        $this->assertTrue($school->subscription_ends_at->greaterThan(now()->addMonths(5)));

        // School Admin can immediately resume operational access AND access newly upgraded Pro modules
        $this->actingAs($schoolAdmin)->get(route('dashboard'))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('school.finance.index'))->assertOk();
    }
}
