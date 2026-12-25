<?php

namespace App\Http\Controllers\School;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolUserController extends Controller
{
    public function index(Request $request, QuotaService $quotaService): View
    {
        Gate::authorize('viewAny', User::class);

        $school = $request->user()->school->load('plan');
        $users = User::query()
            ->where('role', '!=', UserRole::Student->value)
            ->orderBy('name')
            ->paginate(15);
        $usage = $quotaService->usageSummary($school);

        return view('school.users.index', compact('school', 'users', 'usage'));
    }

    public function create(Request $request, QuotaService $quotaService): View
    {
        Gate::authorize('create', User::class);

        $school = $request->user()->school->load('plan');
        $usage = $quotaService->usageSummary($school);
        $roles = UserRole::schoolRoles();

        return view('school.users.create', compact('school', 'usage', 'roles'));
    }

    public function store(Request $request, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $school = $request->user()->school->load('plan');
        $quotaService->ensureCanAddUser($school);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(UserRole::schoolRoleValues())],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Alamat email ini sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        User::query()->create([
            'school_id' => $school->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
            'must_change_password' => $request->boolean('must_change_password', true),
        ]);

        return redirect()
            ->route('school.users.index')
            ->with('success', "Akun pengguna {$validated['name']} berhasil ditambahkan.");
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        $school = $request->user()->school->load('plan');
        $roles = UserRole::schoolRoles();

        return view('school.users.edit', compact('school', 'user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(UserRole::schoolRoleValues())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
        ];

        if ((int) $request->user()->id !== (int) $user->id) {
            $payload['is_active'] = $request->boolean('is_active', true);
        }

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('school.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Untuk mengganti kata sandi Anda sendiri, gunakan menu Profil Saya.');
        }

        $tempPassword = 'stf-'.Str::lower(Str::random(8));

        $user->update([
            'password' => $tempPassword,
            'must_change_password' => true,
        ]);

        return back()
            ->with('success', "Kata sandi {$user->name} berhasil direset. Staf wajib menggantinya saat login berikutnya.")
            ->with('reset_credential', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $tempPassword,
            ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('school.users.index')
            ->with('success', "Akun pengguna {$name} berhasil dihapus.");
    }
}
