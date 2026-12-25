@extends('layouts.app')

@section('title', 'Tambah sekolah')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle">Daftarkan profil sekolah, paket awal, dan akun admin pertama.</div>
    <a href="{{ route('super-admin.schools.index') }}" class="btn btn-aplika-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('super-admin.schools.store') }}">
    @csrf
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card card-aplika mb-3">
                <div class="card-header"><h2 class="aplika-section-title">Identitas sekolah</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="SD Islam Terpadu Harapan Bangsa" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NPSN / kode <span class="text-danger">*</span></label>
                            <input type="text" name="npsn_or_code" value="{{ old('npsn_or_code') }}" class="form-control tabular-nums" placeholder="20123456" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Email resmi</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="info@sekolah.sch.id">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" class="form-control tabular-nums" placeholder="0812xxxxxxxx">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tahun ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="active_academic_year" value="{{ old('active_academic_year', $defaultAcademicYear) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="address" rows="2" class="form-control" placeholder="Alamat lengkap sekolah">{{ old('address') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-aplika">
                <div class="card-header"><h2 class="aplika-section-title">Akun admin sekolah</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama admin <span class="text-danger">*</span></label>
                            <input type="text" name="admin_name" value="{{ old('admin_name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email login <span class="text-danger">*</span></label>
                            <input type="email" name="admin_email" value="{{ old('admin_email') }}" class="form-control" placeholder="admin@sekolah.sch.id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kata sandi <span class="text-danger">*</span></label>
                            <input type="password" name="admin_password" class="form-control" placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ulangi kata sandi <span class="text-danger">*</span></label>
                            <input type="password" name="admin_password_confirmation" class="form-control" required>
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
                        <label class="form-label">Paket langganan <span class="text-danger">*</span></label>
                        <select name="plan_id" class="form-select" required>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((int) old('plan_id') === $plan->id)>
                                    {{ $plan->name }} (maks. {{ $plan->max_students ?? '∞' }} siswa, {{ $plan->max_users ?? '∞' }} staf)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status awal <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Enums\SchoolStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected(old('status', 'trial') === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Akhir uji coba</label>
                        <input type="date"
                               name="trial_ends_at"
                               value="{{ old('trial_ends_at', now()->addDays($defaultTrialDays)->format('Y-m-d')) }}"
                               class="form-control tabular-nums">
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Akhir langganan aktif</label>
                        <input type="date"
                               name="subscription_ends_at"
                               value="{{ old('subscription_ends_at') }}"
                               class="form-control tabular-nums">
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-aplika-primary py-2">Simpan sekolah</button>
                <a href="{{ route('super-admin.schools.index') }}" class="btn btn-aplika-secondary">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection
