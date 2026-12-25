@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="aplika-action-row">
    <div>
        <h1 class="aplika-page-title mb-0">{{ $teacher?->full_name ?? $user->name }}</h1>
        <div class="text-meta-sm tabular-nums">
            {{ $teacher?->position ?? 'Guru' }}{{ $activeTerm ? ' · '.$activeTerm->label : '' }}
            &middot; <span class="js-live-date"></span>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag tabular-nums fs-6 px-3 py-1">
            <i class="bi bi-clock me-1"></i><span class="js-live-clock">--:--:--</span>
        </span>
        <a href="{{ route('school.attendance.scanner') }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-qr-code-scan me-1"></i> Scanner Siswa
        </a>
        <a href="{{ route('school.leaves.index') }}" class="btn btn-sm btn-aplika-primary">
            <i class="bi bi-envelope-paper me-1"></i> Perizinan
        </a>
    </div>
</div>

@if($teacher === null)
    <div class="alert-aplika alert-aplika-warning mb-3">
        <div>
            <i class="bi bi-exclamation-triangle me-2"></i>
            Akun login Anda belum ditautkan ke data <strong>Guru &amp; Staf</strong>. Minta Admin Sekolah menautkan akun Anda di menu <em>Guru &amp; Staf &rarr; Ubah</em> agar QR Absensi dan jadwal mengajar pribadi aktif.
        </div>
    </div>
@endif

@if($holidayStatus['is_day_off'])
    <div class="alert-aplika alert-aplika-success mb-3">
        <div>
            <i class="bi bi-calendar-heart me-2"></i>
            <strong>Hari Libur:</strong> {{ $holidayStatus['label'] }}. Tidak wajib melakukan absensi hari ini.
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-aplika h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Absensi &amp; QR Saya Hari Ini</h2>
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
            <div class="card-body">
                <div class="row g-2 mb-3 text-center">
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light">
                            <div class="text-meta">Jam Masuk</div>
                            <div class="fw-bold fs-5 tabular-nums">{{ $todayAttendance?->check_in_at?->format('H:i') ?? '--:--' }}</div>
                            <div class="text-meta">Batas {{ $school->attendanceInCutoff('teacher') }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light">
                            <div class="text-meta">Jam Pulang</div>
                            <div class="fw-bold fs-5 tabular-nums">{{ $todayAttendance?->check_out_at?->format('H:i') ?? '--:--' }}</div>
                            <div class="text-meta">Jadwal {{ $school->attendanceOutTime('teacher') }}</div>
                        </div>
                    </div>
                </div>

                @if($teacher !== null)
                    <div class="text-center border rounded-3 p-3 bg-white">
                        @if($teacher->hasPhoto())
                            <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                <img src="{{ route('school.attendance.my-photo') }}" alt="{{ $teacher->full_name }}" class="rounded-circle object-fit-cover" style="width: 36px; height: 36px; border: 2px solid #0d9488;">
                                <div class="text-start lh-sm">
                                    <div class="small fw-semibold">{{ $teacher->full_name }}</div>
                                    <div class="text-meta tabular-nums"><span class="js-live-clock">--:--:--</span></div>
                                </div>
                            </div>
                        @endif
                        <img id="teacher-qr-img" src="{{ $qrToken['qr_data_uri'] ?? '' }}" alt="QR Absensi Guru" class="{{ $qrToken ? '' : 'd-none' }}" style="width: 190px; height: 190px; max-width: 100%;">
                        <div id="teacher-qr-alert" class="alert-aplika alert-aplika-warning text-start small mb-0 {{ $qrToken ? 'd-none' : '' }}">
                            <i class="bi bi-shield-lock me-1"></i>
                            <span id="teacher-qr-alert-text">Memverifikasi perangkat{{ $school->hasGeofenceConfigured() ? ' & lokasi GPS sekolah' : '' }}...</span>
                        </div>
                        <div class="small text-muted mt-2 tabular-nums">
                            QR dinamis diperbarui otomatis dalam <strong id="teacher-qr-countdown">{{ $qrToken['ttl'] ?? $school->attendanceQrTtl() }}</strong> detik
                        </div>
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <button type="button" id="btn-refresh-teacher-qr" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-arrow-clockwise me-1"></i> Segarkan QR
                            </button>
                            <a href="{{ route('school.attendance.my-report') }}" class="btn btn-sm btn-aplika-primary">
                                <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Absensi
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="card card-aplika h-100"><div class="card-body">
                    <div class="kpi-label"><i class="bi bi-check2-circle"></i><span>Hadir</span></div>
                    <div class="kpi-value">{{ $monthSummary['present'] }}</div>
                    <div class="kpi-meta">Bulan ini</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-aplika h-100"><div class="card-body">
                    <div class="kpi-label"><i class="bi bi-clock-history"></i><span>Terlambat</span></div>
                    <div class="kpi-value">{{ $monthSummary['late'] }}</div>
                    <div class="kpi-meta">Bulan ini</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-aplika h-100"><div class="card-body">
                    <div class="kpi-label"><i class="bi bi-briefcase"></i><span>Dinas</span></div>
                    <div class="kpi-value">{{ $monthSummary['duty'] }}</div>
                    <div class="kpi-meta">Tugas luar</div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-aplika h-100"><div class="card-body">
                    <div class="kpi-label"><i class="bi bi-envelope-paper"></i><span>Sakit / Izin</span></div>
                    <div class="kpi-value">{{ $monthSummary['sick'] + $monthSummary['permission'] }}</div>
                    <div class="kpi-meta"><a href="{{ route('school.leaves.index', ['tab' => 'teachers']) }}" class="text-decoration-none text-aplika-primary fw-medium">Ajukan izin</a></div>
                </div></div>
            </div>
        </div>

        <div class="card card-aplika mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Jadwal mengajar hari ini</h2>
                <a href="{{ route('school.schedules.index') }}" class="btn-ghost">Semua jadwal</a>
            </div>
            <div class="aplika-list-divider">
                @forelse($todaySchedules as $slot)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="schedule-time">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</div>
                            <div class="fw-semibold text-truncate">{{ $slot->subject?->name }}</div>
                            <div class="text-meta">{{ $slot->academicClass?->name ?? '-' }}</div>
                        </div>
                        @if($slot->room)
                            <span class="plan-tag flex-shrink-0">{{ $slot->room }}</span>
                        @endif
                    </div>
                @empty
                    <div class="aplika-list-row text-center text-meta-sm py-4">Tidak ada jadwal mengajar hari ini.</div>
                @endforelse
            </div>
        </div>

        @if($homeroomClasses->isNotEmpty())
            <div class="card card-aplika">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="aplika-section-title">Kelas wali &amp; persetujuan izin siswa</h2>
                    <a href="{{ route('school.leaves.index', ['tab' => 'students']) }}" class="btn-ghost">
                        Kelola izin @if($pendingStudentLeaves->isNotEmpty()) ({{ $pendingStudentLeaves->count() }}) @endif
                    </a>
                </div>
                <div class="aplika-list-divider">
                    @foreach($homeroomClasses as $cls)
                        <div class="aplika-list-row d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $cls->name }}</div>
                                <div class="text-meta tabular-nums">{{ $cls->students_count }} siswa aktif</div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('school.attendance.index', ['class_id' => $cls->id]) }}" class="btn btn-sm btn-aplika-secondary">Absensi Kelas</a>
                                <a href="{{ route('school.grades.index', ['class_id' => $cls->id]) }}" class="btn btn-sm btn-aplika-secondary">Input Nilai</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

@if($upcomingCalendar->isNotEmpty())
    <div class="card card-aplika">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="aplika-section-title">Kalender pendidikan terdekat</h2>
            <a href="{{ route('school.calendar.index') }}" class="btn-ghost">Lihat kalender</a>
        </div>
        <div class="aplika-list-divider">
            @foreach($upcomingCalendar as $ev)
                <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $ev->title }}</div>
                        <div class="text-meta tabular-nums">
                            {{ $ev->start_date->format('d M Y') }}@if(! $ev->start_date->isSameDay($ev->end_date)) &ndash; {{ $ev->end_date->format('d M Y') }}@endif
                            &middot; {{ $ev->typeLabel() }}
                        </div>
                    </div>
                    <span class="status-pill {{ $ev->is_day_off ? 'status-warning' : 'status-active' }} flex-shrink-0">
                        <span class="status-dot"></span><span>{{ $ev->is_day_off ? 'Libur' : 'Agenda' }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection

@if($teacher !== null)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrUrl = @json(route('school.attendance.my-qr'));
    const requiresGeo = @json($school->hasGeofenceConfigured());
    const needsInitialFetch = @json($qrToken === null);
    const imgEl = document.getElementById('teacher-qr-img');
    const alertEl = document.getElementById('teacher-qr-alert');
    const alertText = document.getElementById('teacher-qr-alert-text');
    const cdEl = document.getElementById('teacher-qr-countdown');
    const btnRefresh = document.getElementById('btn-refresh-teacher-qr');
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
@endif
