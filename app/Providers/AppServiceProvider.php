<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\Attendance;
use App\Models\ClassCategory;
use App\Models\ClassSchedule;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamSchedule;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Payment;
use App\Models\PpdbApplicant;
use App\Models\PpdbWave;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Policies\TenantModelPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Student::class, TenantModelPolicy::class);
        Gate::policy(AcademicClass::class, TenantModelPolicy::class);
        Gate::policy(Teacher::class, TenantModelPolicy::class);
        Gate::policy(PpdbApplicant::class, TenantModelPolicy::class);
        Gate::policy(Letter::class, TenantModelPolicy::class);
        Gate::policy(FeeType::class, TenantModelPolicy::class);
        Gate::policy(StudentBill::class, TenantModelPolicy::class);
        Gate::policy(Payment::class, TenantModelPolicy::class);
        Gate::policy(Attendance::class, TenantModelPolicy::class);
        Gate::policy(Asset::class, TenantModelPolicy::class);
        Gate::policy(AssetLog::class, TenantModelPolicy::class);
        Gate::policy(SchoolUnit::class, TenantModelPolicy::class);
        Gate::policy(LetterTemplate::class, TenantModelPolicy::class);
        Gate::policy(PpdbWave::class, TenantModelPolicy::class);
        Gate::policy(Invoice::class, TenantModelPolicy::class);
        Gate::policy(ClassCategory::class, TenantModelPolicy::class);
        Gate::policy(AcademicTerm::class, TenantModelPolicy::class);
        Gate::policy(Subject::class, TenantModelPolicy::class);
        Gate::policy(ClassSchedule::class, TenantModelPolicy::class);
        Gate::policy(ExamEvent::class, TenantModelPolicy::class);
        Gate::policy(ExamSchedule::class, TenantModelPolicy::class);
        Gate::policy(ExamCard::class, TenantModelPolicy::class);
        Gate::policy(ReportTemplate::class, TenantModelPolicy::class);
        Gate::policy(StudentGrade::class, TenantModelPolicy::class);
        Gate::policy(ReportCard::class, TenantModelPolicy::class);

        Gate::define('super-admin', fn (User $user): bool => $user->isSuperAdmin());

        Gate::define('plan-feature', function (User $user, string $featureKey): bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            return $user->school?->hasFeature($featureKey) ?? false;
        });

        Gate::define('manage-school-users', fn (User $user): bool => $user->hasRole(UserRole::SchoolAdmin));
        Gate::define('manage-school-settings', fn (User $user): bool => $user->hasRole(UserRole::SchoolAdmin));
    }
}
