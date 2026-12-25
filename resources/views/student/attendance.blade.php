@extends('layouts.student')

@section('title', 'Absensi & Izin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="aplika-page-title mb-0">Absensi &amp; Perizinan</h1>
        <div class="text-meta-sm tabular-nums">
            {{ $student->full_name }} &middot; {{ $student->academicClass?->name ?? 'Tanpa kelas' }}
            &middot; <span class="js-live-date"></span>
        </div>
    </div>
    <span class="plan-tag tabular-nums fs-6 px-3 py-1">
        <i class="bi bi-clock me-1"></i><span class="js-live-clock">--:--:--</span>
    </span>
</div>

@if($holidayStatus['is_day_off'])
    <div class="alert-aplika alert-aplika-success mb-3">
        <div>
            <i class="bi bi-calendar-heart me-2"></i>
            <strong>Hari Libur:</strong> {{ $holidayStatus['label'] }}. Tidak wajib absen hari ini.
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">QR Absensi Saya</h2>
                @if($todayAttendance)
                    <span class="status-pill {{ $todayAttendance->statusBadgeClass() }}">
                        <span class="status-dot"></span><span>{{ $todayAttendance->statusLabel() }}</span>
                    </span>
                @else
                    <span class="status-pill {{ $holidayStatus['is_day_off'] ? 'status-neutral' : 'status-warning' }}">
                        <span class="status-dot"></span><span>{{ $holidayStatus['is_day_off'] ? 'Libur' : 'Belum Absen' }}</span>
                    </span>
                @endif
            </div>
            <div class="card-body text-center">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light">
                            <div class="text-meta">Masuk</div>
                            <div class="fw-bold fs-5 tabular-nums">{{ $todayAttendance?->check_in_at?->format('H:i') ?? '--:--' }}</div>
                            <div class="text-meta">Batas {{ $school->attendanceInCutoff('student') }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light">
                            <div class="text-meta">Pulang</div>
                            <div class="fw-bold fs-5 tabular-nums">{{ $todayAttendance?->check_out_at?->format('H:i') ?? '--:--' }}</div>
                            <div class="text-meta">Jadwal {{ $school->attendanceOutTime('student') }}</div>
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-white d-inline-block" style="min-width: 240px;">
                    @if($student->portalPhotoUrl())
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                            <img src="{{ $student->portalPhotoUrl() }}" alt="{{ $student->full_name }}" class="rounded-circle object-fit-cover" style="width: 36px; height: 36px; border: 2px solid #0d9488;">
                            <div class="text-start lh-sm">
                                <div class="small fw-semibold">{{ $student->full_name }}</div>
                                <div class="text-meta tabular-nums"><span class="js-live-clock">--:--:--</span></div>
                            </div>
                        </div>
                    @endif
                    <img id="student-qr-img" src="{{ $qrToken['qr_data_uri'] ?? '' }}" alt="QR Absensi Siswa" class="{{ $qrToken ? '' : 'd-none' }}" style="width: 210px; height: 210px; max-width: 100%;">
                    <div id="student-qr-alert" class="alert-aplika alert-aplika-warning text-start small mb-0 {{ $qrToken ? 'd-none' : '' }}">
                        <i class="bi bi-shield-lock me-1"></i>
                        <span id="student-qr-alert-text">Memverifikasi perangkat{{ $school->hasGeofenceConfigured() ? ' & lokasi GPS sekolah' : '' }}...</span>
                    </div>
                </div>
                <div class="small text-muted mt-2 tabular-nums">
                    Tunjukkan ke Scanner Gerbang/Piket. QR diperbarui otomatis dalam <strong id="student-qr-countdown">{{ $qrToken['ttl'] ?? $school->attendanceQrTtl() }}</strong> detik.
                </div>
                <button type="button" id="btn-refresh-student-qr" class="btn btn-sm btn-aplika-secondary mt-2">
                    <i class="bi bi-arrow-clockwise me-1"></i> Segarkan QR
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-aplika h-100">
            <div class="card-header">
                <h2 class="aplika-section-title">Ajukan Izin / Sakit / Terlambat / Meninggalkan Kelas</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('student.leaves.store') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label">Jenis pengajuan <span class="text-danger">*</span></label>
                        <select name="category" class="form-select form-select-sm" required>
                            @foreach($leaveCategories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Jam (khusus terlambat / keluar kelas)</label>
                        <input type="text" name="planned_time" value="{{ old('planned_time') }}" class="form-control form-control-sm tabular-nums js-time-24h" placeholder="Mis. 08:30">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Tanggal mulai <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Tanggal selesai <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" value="{{ old('end_date', now()->toDateString()) }}" class="form-control form-control-sm tabular-nums" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Alasan lengkap <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="Jelaskan alasan sakit/izin/keperluan..." required>{{ old('reason') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Lampiran surat dokter / bukti (opsional, JPG/PNG/PDF maks 3MB)</label>
                        <input type="file" name="attachment" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <span class="text-meta">Persetujuan oleh Wali Kelas{{ $student->academicClass?->homeroomTeacher ? ': '.$student->academicClass->homeroomTeacher->full_name : '' }}</span>
                        <button type="submit" class="btn btn-sm btn-aplika-primary">Kirim pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card card-aplika mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="aplika-section-title">Laporan kehadiran bulanan</h2>
        <form method="GET" action="{{ route('student.attendance') }}" class="d-flex gap-2">
            @php
                $idMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
            @endphp
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($idMonths as $m => $mName)
                    <option value="{{ $m }}" @selected((int) $month === $m)>{{ $mName }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2020" max="2035" class="form-control form-control-sm tabular-nums" style="width: 90px;" onchange="this.form.submit()">
        </form>
    </div>
    <div class="card-body pb-2">
        <div class="row g-2 mb-3">
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Hadir</div><div class="fw-bold fs-5 text-success tabular-nums">{{ $summary['present'] }}</div></div></div>
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Terlambat</div><div class="fw-bold fs-5 text-warning tabular-nums">{{ $summary['late'] }}</div></div></div>
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Sakit</div><div class="fw-bold fs-5 tabular-nums">{{ $summary['sick'] }}</div></div></div>
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Izin</div><div class="fw-bold fs-5 tabular-nums">{{ $summary['permission'] }}</div></div></div>
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Alpa</div><div class="fw-bold fs-5 text-danger tabular-nums">{{ $summary['absent'] }}</div></div></div>
            <div class="col-4 col-md-2"><div class="p-2 rounded-3 bg-light text-center"><div class="text-meta">Hari Efektif</div><div class="fw-bold fs-5 tabular-nums">{{ $effectiveDays }}</div></div></div>
        </div>
    </div>
    @if($records->isEmpty())
        <div class="card-body text-center py-4 text-meta-sm border-top">Belum ada catatan absensi pada bulan ini.</div>
    @else
        <div class="table-responsive">
            <table class="table table-aplika table-responsive-cards mb-0">
                <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Masuk</th>
                    <th>Pulang</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
                </thead>
                <tbody>
                @foreach($records as $rec)
                    <tr>
                        <td class="tabular-nums fw-medium">{{ $rec->attendance_date->format('d M Y') }}</td>
                        <td data-label="Masuk" class="tabular-nums">{{ $rec->check_in_at?->format('H:i') ?? '-' }}</td>
                        <td data-label="Pulang" class="tabular-nums">{{ $rec->check_out_at?->format('H:i') ?? '-' }}</td>
                        <td data-label="Status">
                            <span class="status-pill {{ $rec->statusBadgeClass() }}">
                                <span class="status-dot"></span><span>{{ $rec->statusLabel() }}</span>
                            </span>
                        </td>
                        <td data-label="Keterangan" class="text-meta">{{ $rec->notes ?: '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card card-aplika">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="aplika-section-title">Riwayat pengajuan izin saya</h2>
        <span class="plan-tag tabular-nums">{{ $leaveRequests->count() }}</span>
    </div>
    @if($leaveRequests->isEmpty())
        <div class="card-body text-center py-4 text-meta-sm">Belum ada pengajuan izin.</div>
    @else
        <div class="aplika-list-divider">
            @foreach($leaveRequests as $req)
                <div class="aplika-list-row d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold">
                            {{ $req->categoryLabel() }}
                            <span class="text-meta tabular-nums fw-normal">
                                &middot; {{ $req->start_date->format('d M Y') }}@if(! $req->start_date->isSameDay($req->end_date)) &ndash; {{ $req->end_date->format('d M Y') }}@endif
                                @if($req->planned_time) &middot; {{ substr((string) $req->planned_time, 0, 5) }} @endif
                            </span>
                        </div>
                        <div class="small text-muted">{{ $req->reason }}</div>
                        @if($req->attachment_path)
                            <a href="{{ route('student.leaves.attachment', $req) }}" target="_blank" class="small text-aplika-primary text-decoration-none">
                                <i class="bi bi-paperclip me-1"></i>Lihat lampiran
                            </a>
                        @endif
                        @if($req->review_notes)
                            <div class="text-meta mt-1">Catatan pemeriksa: {{ $req->review_notes }}</div>
                        @endif
                    </div>
                    <span class="status-pill {{ $req->statusBadgeClass() }} flex-shrink-0">
                        <span class="status-dot"></span><span>{{ $req->statusLabel() }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrUrl = @json(route('student.attendance.qr'));
    const requiresGeo = @json($school->hasGeofenceConfigured());
    const needsInitialFetch = @json($qrToken === null);
    const imgEl = document.getElementById('student-qr-img');
    const alertEl = document.getElementById('student-qr-alert');
    const alertText = document.getElementById('student-qr-alert-text');
    const cdEl = document.getElementById('student-qr-countdown');
    const btnRefresh = document.getElementById('btn-refresh-student-qr');
    let remaining = @json($qrToken['ttl'] ?? $school->attendanceQrTtl());
    let fetching = false;

    function getGeoCoords() {
        return new Promise(function (resolve) {
            if (!requiresGeo || !('geolocation' in navigator)) {
                resolve(null);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function (pos) { resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }); },
                function () { resolve(null); },
                { enableHighAccuracy: true, timeout: 8000, maximumAge: 15000 }
            );
        });
    }

    async function refreshQr() {
        if (fetching) return;
        fetching = true;
        try {
            const coords = await getGeoCoords();
            let url = qrUrl;
            if (coords) {
                url += '?lat=' + encodeURIComponent(coords.lat) + '&lng=' + encodeURIComponent(coords.lng);
            }
            const resp = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            const data = await resp.json().catch(() => ({}));
            if (resp.ok && data.ok && data.qr_data_uri) {
                imgEl.src = data.qr_data_uri;
                imgEl.classList.remove('d-none');
                if (alertEl) alertEl.classList.add('d-none');
                remaining = data.ttl || 30;
                if (cdEl) cdEl.textContent = String(remaining);
            } else {
                imgEl.classList.add('d-none');
                if (alertEl) alertEl.classList.remove('d-none');
                if (alertText) alertText.textContent = data.message || 'Gagal memuat QR Absensi.';
            }
        } catch (e) {
            if (alertEl) alertEl.classList.remove('d-none');
            if (alertText) alertText.textContent = 'Koneksi terputus saat memperbarui QR.';
        } finally {
            fetching = false;
        }
    }

    if (needsInitialFetch) refreshQr();
    if (btnRefresh) btnRefresh.addEventListener('click', refreshQr);

    // Pause QR polling when tab/screen is hidden to save server load at peak morning rush
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && remaining <= 2) {
            refreshQr();
        }
    });

    setInterval(function () {
        if (document.hidden) return;
        remaining--;
        if (remaining <= 0) {
            refreshQr();
        } else if (cdEl) {
            cdEl.textContent = String(remaining);
        }
    }, 1000);
});
</script>
@endpush
