<?php

namespace App\Http\Controllers\School;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilePhotoService;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Teacher::class);

        $school = $request->user()->school;
        $teachers = Teacher::query()
            ->with('user')
            ->orderBy('full_name')
            ->get();

        return view('school.teachers.index', compact('school', 'teachers'));
    }

    public function create(): View
    {
        Gate::authorize('create', Teacher::class);
        $availableUsers = $this->availableStaffUsers();

        return view('school.teachers.create', compact('availableUsers'));
    }

    public function store(Request $request, ProfilePhotoService $photos, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('create', Teacher::class);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'nip_or_nuptk' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'account_mode' => ['nullable', Rule::in(['none', 'existing', 'create'])],
            'user_id' => [
                'nullable',
                'required_if:account_mode,existing',
                Rule::exists('users', 'id')->where('school_id', $school->id),
                Rule::unique('teachers', 'user_id'),
            ],
            'account_email' => ['nullable', 'required_if:account_mode,create', 'email', 'max:150', 'unique:users,email'],
            'account_password' => ['nullable', 'required_if:account_mode,create', 'string', 'min:8'],
        ]);

        $accountMode = $validated['account_mode'] ?? 'none';
        if ($accountMode === 'create') {
            $quotaService->ensureCanAddUser($school);
        }

        $payload = collect($validated)->except(['photo', 'account_mode', 'user_id', 'account_email', 'account_password'])->all();
        if ($request->hasFile('photo')) {
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "teacher-photos/{$school->id}");
        }

        DB::transaction(function () use ($school, $payload, $accountMode, $validated): void {
            $userId = null;
            if ($accountMode === 'create' && ! empty($validated['account_email'])) {
                $user = User::query()->create([
                    'school_id' => $school->id,
                    'name' => $validated['full_name'],
                    'email' => $validated['account_email'],
                    'password' => $validated['account_password'],
                    'role' => UserRole::Teacher,
                    'is_active' => $validated['status'] === 'active',
                    'must_change_password' => true,
                ]);
                $userId = $user->id;
            } elseif ($accountMode === 'existing' && ! empty($validated['user_id'])) {
                $alreadyUsed = Teacher::query()->where('user_id', (int) $validated['user_id'])->exists();
                if (! $alreadyUsed) {
                    $userId = (int) $validated['user_id'];
                }
            }

            Teacher::query()->create([
                ...$payload,
                'school_id' => $school->id,
                'user_id' => $userId,
            ]);
        });

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru/staf {$validated['full_name']} berhasil ditambahkan.");
    }

    public function edit(Teacher $teacher): View
    {
        Gate::authorize('update', $teacher);
        $teacher->load('user');
        $availableUsers = $this->availableStaffUsers($teacher->user_id);

        return view('school.teachers.edit', compact('teacher', 'availableUsers'));
    }

    public function update(Request $request, Teacher $teacher, ProfilePhotoService $photos, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('update', $teacher);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'nip_or_nuptk' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'account_mode' => ['nullable', Rule::in(['keep', 'none', 'existing', 'create'])],
            'user_id' => [
                'nullable',
                'required_if:account_mode,existing',
                Rule::exists('users', 'id')->where('school_id', $school->id),
                Rule::unique('teachers', 'user_id')->ignore($teacher->id),
            ],
            'account_email' => ['nullable', 'required_if:account_mode,create', 'email', 'max:150', 'unique:users,email'],
            'account_password' => ['nullable', 'required_if:account_mode,create', 'string', 'min:8'],
        ]);

        $accountMode = $validated['account_mode'] ?? 'keep';
        if ($accountMode === 'create') {
            $quotaService->ensureCanAddUser($school);
        }

        $payload = collect($validated)->except(['photo', 'remove_photo', 'account_mode', 'user_id', 'account_email', 'account_password'])->all();
        if ($request->boolean('remove_photo') && ! empty($teacher->photo_path)) {
            $photos->delete($teacher->photo_path);
            $payload['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $photos->delete($teacher->photo_path);
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "teacher-photos/{$school->id}");
        }

        DB::transaction(function () use ($school, $teacher, $payload, $accountMode, $validated): void {
            if ($accountMode === 'none') {
                $payload['user_id'] = null;
            } elseif ($accountMode === 'existing') {
                $candidateId = ! empty($validated['user_id']) ? (int) $validated['user_id'] : null;
                $conflict = $candidateId !== null && Teacher::query()
                    ->where('user_id', $candidateId)
                    ->where('id', '!=', $teacher->id)
                    ->exists();
                if (! $conflict) {
                    $payload['user_id'] = $candidateId;
                }
            } elseif ($accountMode === 'create' && ! empty($validated['account_email'])) {
                $user = User::query()->create([
                    'school_id' => $school->id,
                    'name' => $validated['full_name'],
                    'email' => $validated['account_email'],
                    'password' => $validated['account_password'],
                    'role' => UserRole::Teacher,
                    'is_active' => $validated['status'] === 'active',
                    'must_change_password' => true,
                ]);
                $payload['user_id'] = $user->id;
            }

            $teacher->update($payload);
        });

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru/staf {$teacher->full_name} berhasil diperbarui.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function availableStaffUsers(?int $includeUserId = null)
    {
        $usedUserIds = Teacher::query()
            ->whereNotNull('user_id')
            ->when($includeUserId !== null, fn ($q) => $q->where('user_id', '!=', $includeUserId))
            ->pluck('user_id')
            ->all();

        return User::query()
            ->whereIn('role', UserRole::schoolRoleValues())
            ->whereNotIn('id', $usedUserIds)
            ->orderBy('name')
            ->get();
    }

    public function photo(Teacher $teacher, ProfilePhotoService $photos): StreamedResponse
    {
        Gate::authorize('viewAny', Teacher::class);

        return $photos->response($teacher->photo_path);
    }

    public function destroy(Teacher $teacher, ProfilePhotoService $photos): RedirectResponse
    {
        Gate::authorize('delete', $teacher);

        $name = $teacher->full_name;
        $photos->delete($teacher->photo_path);
        $teacher->delete();

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru/staf {$name} berhasil dihapus.");
    }

    public function resetDevice(Teacher $teacher): RedirectResponse
    {
        Gate::authorize('update', $teacher);

        if (! $teacher->user_id || ! $teacher->user) {
            return back()->with('error', 'Guru/staf ini belum terhubung ke akun login.');
        }

        $teacher->user->resetBoundDevice();

        return back()->with('success', "Ikatan perangkat HP {$teacher->full_name} berhasil direset.");
    }
}
