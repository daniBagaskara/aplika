@extends('layouts.app')

@section('title', 'Mata pelajaran')

@section('content')
<div class="row g-3">
    @if(auth()->user()->isSchoolAdmin())
        <div class="col-lg-4">
            <form method="POST" action="{{ route('school.subjects.store') }}" class="card card-aplika">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Tambah mata pelajaran</h2></div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label">Kode</label>
                            <input type="text" name="code" class="form-control" placeholder="MTK" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label">Kategori</label>
                            <select name="category" class="form-select" required>
                                @foreach($categoryOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama mata pelajaran</label>
                        <input type="text" name="name" class="form-control" placeholder="Matematika" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">KKM</label>
                            <input type="number" step="0.5" min="0" max="100" name="kkm" value="75" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Urutan</label>
                            <input type="number" min="0" name="sort_order" value="0" class="form-control tabular-nums">
                        </div>
                    </div>
                    @if($units->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label">Unit (opsional)</label>
                            <select name="unit_id" class="form-select">
                                <option value="">Semua unit</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-aplika-primary w-100">Simpan mata pelajaran</button>
                </div>
            </form>
        </div>
    @endif

    <div class="{{ auth()->user()->isSchoolAdmin() ? 'col-lg-8' : 'col-12' }}">
        <div class="card card-aplika">
            @if($subjects->isEmpty())
                <div class="card-body text-center py-5 text-meta-sm">Belum ada mata pelajaran.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-aplika js-datatable">
                        <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Mata pelajaran</th>
                            <th>Kategori</th>
                            <th>KKM</th>
                            @if(auth()->user()->isSchoolAdmin())<th class="text-end no-sort">Aksi</th>@endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($subjects as $subj)
                            <tr>
                                <td class="tabular-nums fw-semibold">{{ $subj->code }}</td>
                                <td class="fw-medium">{{ $subj->name }}</td>
                                <td><span class="plan-tag">{{ $subj->categoryLabel() }}</span></td>
                                <td class="tabular-nums">{{ number_format((float) $subj->kkm, 0) }}</td>
                                @if(auth()->user()->isSchoolAdmin())
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('school.subjects.destroy', $subj) }}" class="d-inline" onsubmit="return confirm('Hapus mapel?');">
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
                    @foreach($subjects as $subj)
                        <div class="aplika-list-row">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <div class="fw-semibold">{{ $subj->name }}</div>
                                    <div class="text-meta tabular-nums">{{ $subj->code }} &middot; KKM {{ number_format((float) $subj->kkm, 0) }}</div>
                                </div>
                                <span class="plan-tag">{{ $subj->categoryLabel() }}</span>
                            </div>
                            @if(auth()->user()->isSchoolAdmin())
                                <div class="d-flex justify-content-end">
                                    <form method="POST" action="{{ route('school.subjects.destroy', $subj) }}" onsubmit="return confirm('Hapus mapel?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
