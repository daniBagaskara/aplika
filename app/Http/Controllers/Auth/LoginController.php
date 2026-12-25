<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function home(Request $request): RedirectResponse
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        return redirect()->to($this->redirectTargetFor($request->user()));
    }

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Backward compatible: accept either "email" or "identity" input
        $rawIdentity = trim((string) ($request->input('identity') ?? $request->input('email') ?? ''));
        $request->merge(['identity' => $rawIdentity]);

        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
            'school_code' => ['nullable', 'string', 'max:50'],
        ], [
            'identity.required' => 'Email atau NIS wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identity = $credentials['identity'];
        $errorKey = $request->has('email') && ! $request->has('identity') ? 'email' : 'identity';
        $throttleKey = Str::transliterate(Str::lower($identity).'|'.$request->ip());
        $ipThrottleKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 30)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipThrottleKey));

            throw ValidationException::withMessages([
                $errorKey => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = $this->resolveUserByIdentity($identity, $credentials['school_code'] ?? null, $errorKey);

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 60);

            throw ValidationException::withMessages([
                $errorKey => 'Email/NIS atau kata sandi tidak sesuai.',
                'email' => 'Email/NIS atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                $errorKey => 'Akun ini sedang dinonaktifkan.',
                'email' => 'Akun ini sedang dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended($this->redirectTargetFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectTargetFor(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return route('super-admin.dashboard');
        }

        if ($user->isStudent()) {
            return route('student.dashboard');
        }

        return route('dashboard');
    }

    private function resolveUserByIdentity(string $identity, ?string $schoolCode, string $errorKey): ?User
    {
        if (str_contains($identity, '@')) {
            return User::withoutSchoolScope()
                ->where('email', $identity)
                ->first();
        }

        // Student login by NIS
        $studentQuery = Student::withoutSchoolScope()
            ->where('nis', $identity)
            ->whereNotNull('user_id');

        if (filled($schoolCode)) {
            $schoolId = School::query()->where('npsn_or_code', trim($schoolCode))->value('id');
            if ($schoolId) {
                $studentQuery->where('school_id', $schoolId);
            } else {
                return null;
            }
        }

        $matches = $studentQuery->limit(2)->get();

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                $errorKey => 'NIS ditemukan di beberapa sekolah. Isi Kode Sekolah (NPSN) atau gunakan Email.',
            ]);
        }

        $student = $matches->first();
        if (! $student) {
            return null;
        }

        return User::withoutSchoolScope()->find($student->user_id);
    }
}
