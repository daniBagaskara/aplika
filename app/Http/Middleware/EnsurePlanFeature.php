<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function handle(Request $request, Closure $next, string $featureKey): Response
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

        if ($school !== null && $school->hasFeature($featureKey)) {
            return $next($request);
        }

        $featureMeta = config("aplika.features.{$featureKey}", [
            'label' => $featureKey,
            'module' => 'Modul Terkunci',
            'min_plan' => 'pro',
        ]);

        $message = sprintf(
            'Fitur "%s" tidak tersedia pada paket %s Anda saat ini. Silakan upgrade ke paket %s atau lebih tinggi.',
            $featureMeta['label'],
            $school?->plan?->name ?? 'Aktif',
            strtoupper((string) ($featureMeta['min_plan'] ?? 'pro'))
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'feature' => $featureKey,
                'required_plan' => $featureMeta['min_plan'] ?? 'pro',
            ], 403);
        }

        return response()->view('errors.feature-locked', [
            'school' => $school,
            'featureKey' => $featureKey,
            'featureMeta' => $featureMeta,
            'message' => $message,
        ], 403);
    }
}
