<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileAndPasswordFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_staff_profile_update_and_password_change(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $teacher = User::factory()->forSchool($school, UserRole::Teacher)->create([
            'name' => 'Guru Lama',
            'password' => 'password123',
            'must_change_password' => false,
        ]);

        $this->actingAs($teacher)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Guru Lama')
            ->assertSee($teacher->email);

        $this->actingAs($teacher)->put(route('profile.update'), [
            'name' => 'Guru Baru, S.Pd.',
        ])->assertRedirect();

        $this->assertSame('Guru Baru, S.Pd.', $teacher->fresh()->name);

        // Wrong current password rejected
        $this->actingAs($teacher)->put(route('profile.password'), [
            'current_password' => 'salah1234',
            'password' => 'PasswordBaru99',
            'password_confirmation' => 'PasswordBaru99',
        ])->assertSessionHasErrors('current_password');

        // Reusing same password rejected
        $this->actingAs($teacher)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password');

        // Valid change updates password and timestamp
        $this->actingAs($teacher)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'PasswordBaru99',
            'password_confirmation' => 'PasswordBaru99',
        ])->assertRedirect();

        $teacher->refresh();
        $this->assertTrue(Hash::check('PasswordBaru99', $teacher->password));
        $this->assertNotNull($teacher->password_changed_at);
        $this->assertFalse($teacher->must_change_password);
    }

    public function test_must_change_password_redirects_until_changed(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $user = User::factory()->forSchool($school, UserRole::Teacher)->create([
            'password' => 'TempPass123',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('password.force.form'));

        $this->actingAs($user)->get(route('password.force.form'))
            ->assertOk()
            ->assertSee('Buat kata sandi baru');

        // Cannot reuse temporary password
        $this->actingAs($user)->put(route('password.force.update'), [
            'current_password' => 'TempPass123',
            'password' => 'TempPass123',
            'password_confirmation' => 'TempPass123',
        ])->assertSessionHasErrors('password');

        // Saving new password clears flag and unlocks dashboard
        $this->actingAs($user)->put(route('password.force.update'), [
            'current_password' => 'TempPass123',
            'password' => 'SandiAmanBaru88',
            'password_confirmation' => 'SandiAmanBaru88',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_super_admin_and_school_admin_can_reset_user_passwords(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $superAdmin = User::factory()->superAdmin()->create();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $staffA = User::factory()->forSchool($schoolA, UserRole::Teacher)->create();
        $staffB = User::factory()->forSchool($schoolB, UserRole::Teacher)->create();

        // Super admin resets school A admin
        $this->actingAs($superAdmin)
            ->post(route('super-admin.schools.users.reset-password', [$schoolA, $adminA]))
            ->assertRedirect()
            ->assertSessionHas('reset_credential');

        $this->assertTrue($adminA->fresh()->must_change_password);

        // Super admin cannot reset mismatched school/user pair
        $this->actingAs($superAdmin)
            ->post(route('super-admin.schools.users.reset-password', [$schoolA, $staffB]))
            ->assertNotFound();

        // School admin A resets own staff (clears flag first so middleware passes)
        $adminA->update(['must_change_password' => false]);
        $this->actingAs($adminA)
            ->post(route('school.users.reset-password', $staffA))
            ->assertRedirect()
            ->assertSessionHas('reset_credential');

        $this->assertTrue($staffA->fresh()->must_change_password);

        // Cross-tenant reset blocked (404)
        $this->actingAs($adminA)
            ->post(route('school.users.reset-password', $staffB->id))
            ->assertNotFound();
    }

    public function test_forgot_password_email_and_token_reset_flow(): void
    {
        Notification::fake();

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $user = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create([
            'email' => 'resetme@sekolah.sch.id',
            'password' => 'OldPassword123',
            'must_change_password' => true,
        ]);

        // Forgot password form renders cleanly
        $this->get(route('password.request'))->assertOk()->assertSee('Lupa kata sandi');

        // Sends notification for existing user
        $this->post(route('password.email'), ['email' => 'resetme@sekolah.sch.id'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        // Unknown email returns identical generic message (anti-enumeration)
        $this->post(route('password.email'), ['email' => 'unknown@nowhere.test'])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Complete reset via token
        $token = Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'BrandNewPass99',
            'password_confirmation' => 'BrandNewPass99',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPass99', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);
    }
}
