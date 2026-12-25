@extends('layouts.app')

@section('title', 'Perizinan & Approval')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Tab perizinan">
        <a href="{{ route('school.leaves.index', ['tab' => 'students', 'status' => $statusFilter]) }}" class="{{ $tab === 'students' ? 'active' : '' }}">
            Izin Siswa ({{ $pendingStudentCount }} baru)
        </a>
        <a href="{{ route('school.leaves.index', ['tab' => 'teachers', 'status' => $statusFilter]) }}" class="{{ $tab === 'teachers' ? 'active' : '' }}">
            Izin &amp; Dinas Guru ({{ $pendingTeacherCount }} baru)
        </a>
    </nav>

    <form method="GET" action="{{ route('school.leaves.index') }}" class="d-flex gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="pending" @selected($statusFilter === 'pending')>Menunggu</option>
            <option value="approved" @selected($statusFilter === 'approved')>Disetujui</option>
            <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
        </select>
    </form>
</div>

@if($tab === 'teachers' && $teacher !== null)
    <div class="card card-aplika mb-3">
        <div class="card-header">
            <h2 class="aplika-section-title">Ajukan izin / sakit / tugas dinas luar (Guru &amp; Staf)</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('school.leaves.teachers.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Jenis pengajuan <span class="text-danger">*</span></label>
                    <select name="category" class="form-select form-select-sm" required>
                        @foreach($teacherCategories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Tanggal mulai <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Tanggal selesai <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Jam (opsional)</label>
                    <input type="text" name="planned_time" value="{{ old('planned_time') }}" class="form-control form-control-sm tabular-nums js-time-24h" placeholder="08:30">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Alasan / keterangan <span class="text-danger">*</span></label>
                    <input type="text" name="reason" value="{{ old('reason') }}" class="form-control form-control-sm" placeholder="Contoh: Menghadiri rapat MGMP tingkat kota / surat dokter terlampir" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lampiran bukti (JPG/PNG/PDF, maks 3MB)</label>
                    <input type="file" name="attachment" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-sm btn-aplika-primary">Kirim pengajuan</button>
                </div>
            </form>
        </div>
    </div>
@endif

<div class="card card-aplika">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="aplika-section-title">
            {{ $tab === 'teachers' ? 'Daftar pengajuan izin & dinas guru' : 'Daftar pengajuan izin siswa' }}
        </h2>
        <span class="plan-tag tabular-nums">{{ $items->total() }} data</span>
    </div>

    @if($items->isEmpty())
        <div class="card-body text-center py-5 text-meta-sm">
            @if($tab === 'students' && ! $isAdminOrPrincipal && empty($homeroomClassIds))
                Anda belum ditugaskan sebagai Wali Kelas pada rombel manapun.
            @else
                Belum ada pengajuan izin pada kategori ini.
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-aplika table-responsive-cards mb-0">
                <thead>
                <tr>
                    <th>Pemohon</th>
                    <th>Jenis &amp; Tanggal</th>
                    <th>Alasan &amp; Bukti</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach($items as $req)
                    @php
                        $canAct = $req->isPending() && ($isAdminOrPrincipal || ($tab === 'students' && in_array($req->class_id, $homeroomClassIds, true)));
                    @endphp
                    <tr>
                        <td class="card-cell-title">
                            <div class="fw-semibold">{{ $req->requesterName() }}</div>
                            <div class="text-meta">{{ $req->requesterMeta() }}</div>
                        </td>
                        <td data-label="Jenis & Tanggal">
                            <span class="plan-tag mb-1 d-inline-block">{{ $req->categoryLabel() }}</span>
                            <div class="text-meta tabular-nums">
                                {{ $req->start_date->format('d M Y') }}@if(! $req->start_date->isSameDay($req->end_date)) &ndash; {{ $req->end_date->format('d M Y') }}@endif
                                @if($req->planned_time)
                                    &middot; pukul {{ substr((string) $req->planned_time, 0, 5) }}
                                @endif
                            </div>
                        </td>
                        <td data-label="Alasan">
                            <div class="small">{{ $req->reason }}</div>
                            @if($req->attachment_path)
                                <a href="{{ route('school.leaves.attachment', $req) }}" target="_blank" class="small text-aplika-primary text-decoration-none">
                                    <i class="bi bi-paperclip me-1"></i>Lihat lampiran
                                </a>
                            @endif
                            @if($req->review_notes)
                                <div class="text-meta mt-1">Catatan: {{ $req->review_notes }}</div>
                            @endif
                        </td>
                        <td data-label="Status">
                            <span class="status-pill {{ $req->statusBadgeClass() }}">
                                <span class="status-dot"></span><span>{{ $req->statusLabel() }}</span>
                            </span>
                            @if($req->reviewer)
                                <div class="text-meta mt-1">{{ $req->reviewer->name }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($canAct)
                                <form method="POST" action="{{ route('school.leaves.approve', $req) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-aplika-primary">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('school.leaves.reject', $req) }}" class="d-inline" onsubmit="const n = prompt('Alasan penolakan (opsional):'); if (n === null) return false; this.querySelector('[name=review_notes]').value = n;">
                                    @csrf
                                    <input type="hidden" name="review_notes" value="">
                                    <button type="submit" class="btn btn-sm btn-aplika-secondary text-danger">Tolak</button>
                                </form>
                            @else
                                <span class="text-meta">&mdash;</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="card-body border-top py-2">
                {{ $items->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
