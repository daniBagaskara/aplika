<?php

use App\Exceptions\QuotaExceededException;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSchoolSubscriptionIsActive;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandlePwaPdfDownload;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();
            if ($user?->isSuperAdmin()) {
                return route('super-admin.dashboard');
            }
            if ($user?->isStudent()) {
                return route('student.dashboard');
            }

            return route('dashboard');
        });

        $middleware->web(append: [
            HandlePwaPdfDownload::class,
        ]);

        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'password.changed' => EnsurePasswordChanged::class,
            'role' => EnsureRole::class,
            'school.active' => EnsureSchoolSubscriptionIsActive::class,
            'plan.feature' => EnsurePlanFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (QuotaExceededException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['quota' => $e->getMessage()])
                ->with('error', $e->getMessage());
        });
    })->create();
