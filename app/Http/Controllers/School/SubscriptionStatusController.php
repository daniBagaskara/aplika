<?php

namespace App\Http\Controllers\School;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionStatusController extends Controller
{
    public function locked(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $school = $user->school?->load('plan');

        if ($school !== null && $school->isOperationalAccessAllowed()) {
            return redirect()->route('dashboard');
        }

        $unpaidInvoices = $school
            ? $school->invoices()->with('plan')->where('status', InvoiceStatus::Unpaid->value)->latest()->get()
            : collect();

        return view('school.subscription-locked', compact('user', 'school', 'unpaidInvoices'));
    }
}
