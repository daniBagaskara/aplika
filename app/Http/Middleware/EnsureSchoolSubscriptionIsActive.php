<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolSubscriptionIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $school = $user->school?->loadMissing('plan');

        if ($school === null) {
            abort(403, 'Akun pengguna tidak terhubung dengan institusi sekolah yang valid.');
        }

        if (! $school->isOperationalAccessAllowed()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $school->lockReason(),
                    'status' => $school->status->value,
                ], 403);
            }

            return redirect()->route('subscription.locked');
        }

        return $next($request);
    }
}
