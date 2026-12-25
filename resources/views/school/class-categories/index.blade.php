@extends('layouts.app')

@section('title', 'Kategori kelas')

@section('content')
<div class="row g-3">
    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-4">
            <form method="POST" action="{{ route('school.class-categories.store') }}" class="card card-aplika">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Tambah kategori</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nama kategori</label>
                        <input type="text" name="name" class="form-control" placeholder="IPA / Unggulan / RPL" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Grup</label>
                        <select name="group_type" class="form-select" required>
                            @foreach($groupOptions as $val => $lbl)
                                <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan singkat</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-aplika-primary w-100">Simpan kategori</button>
                </div>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()->isSchoolAdmin() ? 'col-lg-8' : 'col-12' }}">
        <div class="card card-aplika">
            @if($categories->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada kategori kelas.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika">
                        <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Grup</th>
                            <th>Jumlah kelas</th>
                            @if(auth()->user()->isSchoolAdmin())<th class="text-end">Aksi</th>@endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $cat->name }}</div>
                                    @if($cat->description)
                                        <div class="text-meta">{{ $cat->description }}</div>
                                    @endif
                                </td>
                                <td><span class="plan-tag">{{ $cat->groupLabel() }}</span></td>
                                <td class="tabular-nums">{{ $cat->academic_classes_count }}</td>
                                @if(auth()->user()->isSchoolAdmin())
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('school.class-categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Hapus kategori?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aplika-list-divider d-md-none">
                    @foreach($categories as $cat)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <div class="fw-semibold">{{ $cat->name }}</div>
                                    @if($cat->description)
                                        <div class="text-meta">{{ $cat->description }}</div>
                                    @endif
                                </div>
                                <span class="plan-tag">{{ $cat->groupLabel() }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-1">
                                <span class="text-meta-sm tabular-nums">{{ $cat->academic_classes_count }} kelas</span>
                                @if(auth()->user()->isSchoolAdmin())
                                    <form method="POST" action="{{ route('school.class-categories.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
