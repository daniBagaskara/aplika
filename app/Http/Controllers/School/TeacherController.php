<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->orderBy('full_name')
            ->get();

        return view('school.teachers.index', compact('school', 'teachers'));
    }

    public function create(): View
    {
        Gate::authorize('create', Teacher::class);

        return view('school.teachers.create');
    }

    public function store(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        Gate::authorize('create', Teacher::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'nip_or_nuptk' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $payload = collect($validated)->except('photo')->all();
        if ($request->hasFile('photo')) {
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "teacher-photos/{$school->id}");
        }

        Teacher::query()->create([
            ...$payload,
            'school_id' => $school->id,
        ]);

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru/staf {$validated['full_name']} berhasil ditambahkan.");
    }

    public function edit(Teacher $teacher): View
    {
        Gate::authorize('update', $teacher);

        return view('school.teachers.edit', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher, ProfilePhotoService $photos): RedirectResponse
    {
        Gate::authorize('update', $teacher);
        $school = $request->user()->school;

        $validated = $request->validate([
            'nip_or_nuptk' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $payload = collect($validated)->except(['photo', 'remove_photo'])->all();
        if ($request->boolean('remove_photo') && ! empty($teacher->photo_path)) {
            $photos->delete($teacher->photo_path);
            $payload['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $photos->delete($teacher->photo_path);
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "teacher-photos/{$school->id}");
        }

        $teacher->update($payload);

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru/staf {$teacher->full_name} berhasil diperbarui.");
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
}
