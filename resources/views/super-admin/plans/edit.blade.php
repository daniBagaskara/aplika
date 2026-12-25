@extends('layouts.app')

@section('title', 'Atur paket '.$plan->name)

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Sesuaikan kuota, harga siklus, dan hak akses fitur.</div>
    <a href="{{ route('super-admin.plans.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('super-admin.plans.update', $plan) }}">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card card-aplika mb-3">
                <div class="card-header"><h2 class="aplika-section-title">Kuota &amp; harga</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nama paket</label>
                        <input type="text" name="name" value="{{ old('name', $plan->name) }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ringkasan</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description', $plan->description) }}</textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label">Maks. siswa</label>
                            <input type="number" name="max_students" value="{{ old('max_students', $plan->max_students) }}" min="1" class="form-control tabular-nums" placeholder="∞">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Maks. staf</label>
                            <input type="number" name="max_users" value="{{ old('max_users', $plan->max_users) }}" min="1" class="form-control tabular-nums" placeholder="∞">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Akun siswa</label>
                            <input type="number" name="max_student_accounts" value="{{ old('max_student_accounts', $plan->max_student_accounts) }}" min="0" class="form-control tabular-nums" placeholder="∞">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga bulanan (Rp)</label>
                        <input type="number" step="1000" min="0" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga semesteran (Rp)</label>
                        <input type="number" step="1000" min="0" name="semester_price" value="{{ old('semester_price', $plan->semester_price) }}" class="form-control tabular-nums" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Harga tahunan (Rp)</label>
                        <input type="number" step="1000" min="0" name="annual_price" value="{{ old('annual_price', $plan->annual_price) }}" class="form-control tabular-nums" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-aplika-primary w-100 py-2">Simpan perubahan</button>
        </div>

        <div class="col-lg-7">
            <div class="card card-aplika">
                <div class="card-header"><h2 class="aplika-section-title">Fitur paket</h2></div>
                <div class="card-body">
                    @php
                        $grouped = collect($featureCatalog)->groupBy('module');
                        $oldFeatures = old('features');
                    @endphp
                    @foreach($grouped as $moduleName => $items)
                        <div class="mb-3">
                            <div class="fw-semibold text-meta border-bottom pb-1 mb-2">{{ $moduleName }}</div>
                            @foreach($items as $featureKey => $meta)
                                @php
                                    $checked = is_array($oldFeatures)
                                        ? in_array($featureKey, $oldFeatures, true)
                                        : $plan->hasFeature($featureKey);
                                @endphp
                                <div class="form-check py-1">
                                    <input class="form-check-input" type="checkbox" name="features[]" value="{{ $featureKey }}" id="feat_{{ $featureKey }}" @checked($checked)>
                                    <label class="form-check-label d-flex justify-content-between align-items-center gap-2 w-100" for="feat_{{ $featureKey }}">
                                        <span>{{ $meta['label'] }}</span>
                                        <span class="plan-tag">{{ ucfirst($meta['min_plan']) }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
