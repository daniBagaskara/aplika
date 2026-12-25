<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\InvoiceStatus;
use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalSchools = School::query()->count();
        $activeSchools = School::query()
            ->whereIn('status', [SchoolStatus::Active->value, SchoolStatus::Trial->value])
            ->count();
        $lockedSchools = School::query()
            ->whereIn('status', [SchoolStatus::Expired->value, SchoolStatus::Suspended->value])
            ->count();

        $paidRevenue = (float) Invoice::withoutSchoolScope()
            ->where('status', InvoiceStatus::Paid->value)
            ->sum('amount');
        $unpaidCount = Invoice::withoutSchoolScope()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->count();

        $totalActiveStudents = Student::withoutSchoolScope()
            ->where('status', 'active')
            ->count();
        $totalSchoolUsers = User::withoutSchoolScope()
            ->whereNotNull('school_id')
            ->where('role', '!=', \App\Enums\UserRole::Student->value)
            ->count();

        $totalStudentAccounts = User::withoutSchoolScope()
            ->whereNotNull('school_id')
            ->where('role', \App\Enums\UserRole::Student->value)
            ->where('is_active', true)
            ->count();

        $recentSchools = School::query()
            ->with('plan')
            ->withCount([
                'users as staff_users_count' => fn ($q) => $q->withoutSchoolScope()->where('role', '!=', \App\Enums\UserRole::Student->value),
                'users as student_accounts_count' => fn ($q) => $q->withoutSchoolScope()->where('role', \App\Enums\UserRole::Student->value)->where('is_active', true),
                'students as active_students_count' => fn ($q) => $q->withoutSchoolScope()->where('status', 'active'),
            ])
            ->latest()
            ->limit(6)
            ->get();

        $plans = Plan::query()
            ->withCount('schools')
            ->orderBy('monthly_price')
            ->get();

        return view('super-admin.dashboard', compact(
            'totalSchools',
            'activeSchools',
            'lockedSchools',
            'paidRevenue',
            'unpaidCount',
            'totalActiveStudents',
            'totalSchoolUsers',
            'totalStudentAccounts',
            'recentSchools',
            'plans'
        ));
    }
}
