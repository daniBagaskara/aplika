@extends('layouts.app')

@section('title', 'Ubah sekolah')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">{{ $school->name }}</div>
    <a href="{{ route('super-admin.schools.show', $school) }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('super-admin.schools.update', $school) }}">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card card-aplika">
                <div class="card-header"><h2 class="aplika-section-title">Identitas sekolah</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $school->name) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NPSN / kode <span class="text-danger">*</span></label>
                            <input type="text" name="npsn_or_code" value="{{ old('npsn_or_code', $school->npsn_or_code) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Email resmi</label>
                            <input type="email" name="email" value="{{ old('email', $school->email) }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone', $school->phone) }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tahun ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="active_academic_year" value="{{ old('active_academic_year', $school->active_academic_year) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="address" rows="3" class="form-control">{{ old('address', $school->address) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-aplika mb-3">
                <div class="card-header"><h2 class="aplika-section-title">Paket &amp; masa aktif</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Paket aktif <span class="text-danger">*</span></label>
                        <select name="plan_id" class="form-select" required>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((int) old('plan_id', $school->plan_id) === $plan->id)>
                                    {{ $plan->name }} (maks. {{ $plan->max_students ?? '∞' }} siswa, {{ $plan->max_users ?? '∞' }} staf)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status sekolah <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Enums\SchoolStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected(old('status', $school->status->value) === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Akhir uji coba</label>
                        <input type="date"
                               name="trial_ends_at"
                               value="{{ old('trial_ends_at', $school->trial_ends_at?->format('Y-m-d')) }}"
                               class="form-control tabular-nums">
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Akhir langganan aktif</label>
                        <input type="date"
                               name="subscription_ends_at"
                               value="{{ old('subscription_ends_at', $school->subscription_ends_at?->format('Y-m-d')) }}"
                               class="form-control tabular-nums">
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-aplika-primary py-2">Simpan perubahan</button>
                <a href="{{ route('super-admin.schools.show', $school) }}" class="btn btn-aplika-secondary">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection
