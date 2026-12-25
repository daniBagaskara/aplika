@extends('layouts.app')

@section('title', 'Ubah pendaftar PPDB')

@section('content')
<div class="aplika-action-row">
    <div class="aplika-page-subtitle tabular-nums">
        {{ $applicant->full_name }} &middot; Kode {{ $applicant->registration_code }}
    </div>
    <a href="{{ route('school.ppdb.show', $applicant) }}" class="btn btn-aplika-secondary">Kembali ke detail</a>
</div>

<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('school.ppdb.update', $applicant) }}">
                @csrf
                @method('PUT')
                <div class="border-bottom pb-4 mb-4">
                    <h2 class="aplika-section-title mb-3">Keputusan seleksi</h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Status penerimaan <span class="text-danger">*</span></label>
                            <select name="admission_status" class="form-select" required>
                                <option value="pending" @selected(old('admission_status', $applicant->admission_status) === 'pending')>Menunggu Seleksi</option>
                                <option value="accepted" @selected(old('admission_status', $applicant->admission_status) === 'accepted')>Diterima</option>
                                <option value="rejected" @selected(old('admission_status', $applicant->admission_status) === 'rejected')>Ditolak</option>
                            </select>
                        </div>
                        @if($canVerification)
                            <div class="col-md-4">
                                <label class="form-label">Verifikasi berkas</label>
                                <select name="document_status" class="form-select">
                                    <option value="pending" @selected(old('document_status', $applicant->document_status) === 'pending')>Belum Diperiksa</option>
                                    <option value="verified" @selected(old('document_status', $applicant->document_status) === 'verified')>Terverifikasi</option>
                                    <option value="revision" @selected(old('document_status', $applicant->document_status) === 'revision')>Perlu Perbaikan</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Biaya pendaftaran</label>
                                <select name="payment_status" class="form-select">
                                    <option value="unpaid" @selected(old('payment_status', $applicant->payment_status) === 'unpaid')>Belum Bayar</option>
                                    <option value="paid" @selected(old('payment_status', $applicant->payment_status) === 'paid')>Lunas</option>
                                </select>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mb-4">
                    <h2 class="aplika-section-title mb-3">Biodata pendaftar</h2>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name', $applicant->full_name) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis kelamin <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select" required>
                                <option value="L" @selected(old('gender', $applicant->gender) === 'L')>Laki-laki (L)</option>
                                <option value="P" @selected(old('gender', $applicant->gender) === 'P')>Perempuan (P)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal lahir</label>
                            <input type="date" name="birth_date" value="{{ old('birth_date', $applicant->birth_date?->format('Y-m-d')) }}" class="form-control tabular-nums">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nama orang tua / wali <span class="text-danger">*</span></label>
                            <input type="text" name="parent_name" value="{{ old('parent_name', $applicant->parent_name) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. telepon / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="parent_phone" value="{{ old('parent_phone', $applicant->parent_phone) }}" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gelombang / jalur</label>
                            <input type="text" name="wave_or_track" value="{{ old('wave_or_track', $applicant->wave_or_track) }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $applicant->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Catatan panitia</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $applicant->notes) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('school.ppdb.show', $applicant) }}" class="btn btn-aplika-secondary">Batal</a>
                    <button type="submit" class="btn btn-aplika-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
