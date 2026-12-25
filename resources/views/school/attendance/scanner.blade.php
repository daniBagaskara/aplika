@extends('layouts.app')

@section('title', 'Scanner absensi QR')

@section('content')
<div class="aplika-action-row">
    <nav class="aplika-segmented" aria-label="Menu absensi">
        <a href="{{ route('school.attendance.index') }}">Siswa</a>
        @if($canTeacherAndRecap && auth()->user()->hasRole('school_admin', 'principal'))
            <a href="{{ route('school.attendance.teachers') }}">Guru &amp; staf</a>
        @endif
        <a href="{{ route('school.attendance.scanner') }}" class="active">Scanner QR</a>
        @if($canTeacherAndRecap)
            <a href="{{ route('school.attendance.recap') }}">Rekap</a>
        @endif
        @if($school->hasFeature('attendance_analytics'))
            <a href="{{ route('school.attendance.analytics') }}">Analitik</a>
        @endif
    </nav>
    <div class="d-flex align-items-center gap-2">
        <span class="plan-tag tabular-nums"><i class="bi bi-clock me-1"></i><span class="js-live-clock">--:--:--</span></span>
    </div>
</div>

@if($holidayStatus['is_day_off'])
    <div class="alert-aplika alert-aplika-warning mb-3">
        <div>
            <i class="bi bi-calendar-event me-2"></i>
            <strong>Hari Libur:</strong> {{ $holidayStatus['label'] }}. Scan tetap diperbolehkan jika ada kegiatan khusus/ekstra.
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="aplika-section-title">Kiosk Scanner Absensi</h2>
                    <div class="text-meta tabular-nums">
                        Batas masuk: Siswa {{ $school->attendanceInCutoff('student') }} &middot; Guru {{ $school->attendanceInCutoff('teacher') }}
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="form-check form-switch m-0 small">
                        <input class="form-check-input" type="checkbox" id="toggle-voice-tts" checked>
                        <label class="form-check-label" for="toggle-voice-tts" title="Ucapkan nama saat scan berhasil">Suara</label>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode absensi">
                        <input type="radio" class="btn-check" name="scan_mode" id="mode_auto" value="auto" checked>
                        <label class="btn btn-outline-secondary" for="mode_auto">Otomatis</label>

                        <input type="radio" class="btn-check" name="scan_mode" id="mode_in" value="check_in">
                        <label class="btn btn-outline-secondary" for="mode_in">Masuk</label>

                        <input type="radio" class="btn-check" name="scan_mode" id="mode_out" value="check_out">
                        <label class="btn btn-outline-secondary" for="mode_out">Pulang</label>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-pills nav-fill mb-3 gap-2" id="scannerTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active btn-sm" id="tab-camera-btn" data-bs-toggle="pill" data-bs-target="#tab-camera" type="button" role="tab">
                            <i class="bi bi-camera me-1"></i> Kamera HP / Webcam
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link btn-sm" id="tab-usb-btn" data-bs-toggle="pill" data-bs-target="#tab-usb" type="button" role="tab">
                            <i class="bi bi-upc-scan me-1"></i> USB / Bluetooth Scanner
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-camera" role="tabpanel">
                        <div class="border rounded-3 bg-dark text-white text-center overflow-hidden position-relative mb-3" style="min-height: 280px;">
                            <div id="qr-reader" style="width: 100%;"></div>
                            <div id="camera-placeholder" class="p-5">
                                <i class="bi bi-qr-code-scan display-5 d-block mb-2 opacity-75"></i>
                                <div class="small opacity-75 mb-3">Klik tombol di bawah untuk mengaktifkan kamera dan mulai memindai QR siswa{{ auth()->user()->hasRole('school_admin', 'principal') ? ' / guru' : '' }}.</div>
                                <button type="button" id="btn-start-camera" class="btn btn-aplika-primary btn-sm">
                                    <i class="bi bi-camera-video me-1"></i> Aktifkan Kamera
                                </button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small text-muted" id="camera-status">Kamera belum aktif. Pastikan akses HTTPS/localhost diizinkan.</div>
                            <div class="d-flex gap-2">
                                <button type="button" id="btn-switch-camera" class="btn btn-sm btn-aplika-secondary d-none">
                                    <i class="bi bi-arrow-repeat me-1"></i> Ganti Kamera
                                </button>
                                <button type="button" id="btn-stop-camera" class="btn btn-sm btn-outline-danger d-none">
                                    <i class="bi bi-stop-circle me-1"></i> Matikan
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-usb" role="tabpanel">
                        <div class="info-callout info-callout-neutral mb-3">
                            <div class="fw-semibold mb-1"><i class="bi bi-usb-symbol me-1"></i> Mode Hardware Scanner (Plug &amp; Play)</div>
                            <div class="small">Colokkan 2D QR Scanner USB/Bluetooth ke perangkat ini. Kursor akan otomatis terkunci di kolom di bawah — cukup arahkan scanner ke QR layar HP siswa/guru, data langsung tersimpan otomatis.</div>
                        </div>
                        <form id="usb-scan-form" autocomplete="off">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                                <input type="text" id="usb-scan-input" class="form-control tabular-nums" placeholder="Siap menerima scan QR (otomatis Enter)...">
                                <button type="submit" class="btn btn-aplika-primary">Proses</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika mb-3" id="scan-result-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Hasil scan terakhir</h2>
                <span class="text-meta js-live-date"></span>
            </div>
            <div class="card-body text-center py-4" id="scan-result-body">
                <i class="bi bi-qr-code text-muted display-6 d-block mb-2"></i>
                <div class="text-meta-sm">Belum ada QR dipindai pada sesi ini.</div>
            </div>
        </div>

        <div class="card card-aplika">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Log scan hari ini</h2>
                <span class="plan-tag tabular-nums" id="today-scan-count">{{ $recentScans->count() }}</span>
            </div>
            <div class="aplika-list-divider" id="today-scan-list" style="max-height: 360px; overflow-y: auto;">
                @forelse($recentScans as $rec)
                    <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2" data-attendance-id="{{ $rec->id }}">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">
                                {{ $rec->target_type === 'teacher' ? ($rec->teacher?->full_name ?? '-') : ($rec->student?->full_name ?? '-') }}
                            </div>
                            <div class="text-meta tabular-nums">
                                {{ $rec->target_type === 'teacher' ? 'Guru' : ($rec->academicClass?->name ?? 'Siswa') }}
                                &middot; Masuk {{ $rec->check_in_at?->format('H:i') ?? '-' }}
                                @if($rec->check_out_at)
                                    &middot; Pulang {{ $rec->check_out_at->format('H:i') }}
                                @endif
                            </div>
                        </div>
                        <span class="status-pill {{ $rec->statusBadgeClass() }} flex-shrink-0">
                            <span class="status-dot"></span><span>{{ $rec->statusLabel() }}</span>
                        </span>
                    </div>
                @empty
                    <div class="aplika-list-row text-center text-meta-sm py-4" id="empty-scan-row">Belum ada data scan QR hari ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const scanUrl = @json(route('school.attendance.scanner.scan'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const resultBody = document.getElementById('scan-result-body');
    const scanList = document.getElementById('today-scan-list');
    const scanCount = document.getElementById('today-scan-count');
    const usbForm = document.getElementById('usb-scan-form');
    const usbInput = document.getElementById('usb-scan-input');
    const voiceToggle = document.getElementById('toggle-voice-tts');

    const btnStart = document.getElementById('btn-start-camera');
    const btnStop = document.getElementById('btn-stop-camera');
    const btnSwitch = document.getElementById('btn-switch-camera');
    const camPlaceholder = document.getElementById('camera-placeholder');
    const camStatus = document.getElementById('camera-status');

    let html5QrCode = null;
    let cameras = [];
    let currentCamIdx = 0;
    let isSubmitting = false;
    let lastDecoded = '';
    let lastDecodedAt = 0;

    function playBeep(success) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = success ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(success ? 880 : 280, ctx.currentTime);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (success ? 0.14 : 0.28));
        } catch (e) {}
    }

    function speakAnnouncement(data) {
        if (!voiceToggle || !voiceToggle.checked || !('speechSynthesis' in window)) return;
        try {
            window.speechSynthesis.cancel();
            const prefix = data.action === 'check_out' ? 'Sampai jumpa, ' : 'Selamat datang, ';
            const utter = new SpeechSynthesisUtterance(prefix + data.name);
            utter.lang = 'id-ID';
            utter.rate = 1.05;
            window.speechSynthesis.speak(utter);
        } catch (e) {}
    }

    function selectedMode() {
        const checked = document.querySelector('input[name="scan_mode"]:checked');
        return checked ? checked.value : 'auto';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function renderResult(ok, data) {
        if (!ok) {
            resultBody.innerHTML =
                '<div class="alert-aplika alert-aplika-danger text-start mb-0">' +
                '<div><i class="bi bi-x-circle-fill me-2"></i><strong>Gagal:</strong> ' + escapeHtml(data.message || 'Scan gagal.') + '</div>' +
                '</div>';
            return;
        }

        // Large 112px profile photo for immediate visual anti-proxy verification by gate staff
        const photoHtml = data.photo_url
            ? '<img src="' + escapeHtml(data.photo_url) + '" alt="Foto" class="rounded-circle object-fit-cover mb-2 shadow-sm" style="width:112px;height:112px;border:3px solid #0d9488;">'
            : '<div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2 border" style="width:112px;height:112px;"><i class="bi bi-person fs-1 text-muted"></i></div>';

        const holidayHtml = data.holiday_warning
            ? '<div class="small text-warning mt-2">' + escapeHtml(data.holiday_warning) + '</div>'
            : '';

        resultBody.innerHTML =
            photoHtml +
            '<div class="fw-bold fs-4">' + escapeHtml(data.name) + '</div>' +
            '<div class="text-meta mb-2">' + escapeHtml(data.meta) + '</div>' +
            '<span class="status-pill ' + escapeHtml(data.status_badge) + ' mb-2"><span class="status-dot"></span><span>' + escapeHtml(data.status_label) + '</span></span>' +
            '<div class="small fw-medium text-success">' + escapeHtml(data.message) + '</div>' +
            holidayHtml;

        speakAnnouncement(data);

        const emptyRow = document.getElementById('empty-scan-row');
        if (emptyRow) emptyRow.remove();

        const attId = String(data.attendance_id || '');
        const existingRow = attId ? scanList.querySelector('[data-attendance-id="' + attId + '"]') : null;
        const row = existingRow || document.createElement('div');
        row.className = 'aplika-list-row d-flex justify-content-between align-items-center gap-2';
        if (attId) row.setAttribute('data-attendance-id', attId);
        row.innerHTML =
            '<div class="min-w-0">' +
            '<div class="fw-semibold text-truncate">' + escapeHtml(data.name) + '</div>' +
            '<div class="text-meta tabular-nums">' +
            (data.target_type === 'teacher' ? 'Guru' : 'Siswa') +
            ' &middot; Masuk ' + escapeHtml(data.check_in_at || '-') +
            (data.check_out_at ? ' &middot; Pulang ' + escapeHtml(data.check_out_at) : '') +
            '</div></div>' +
            '<span class="status-pill ' + escapeHtml(data.status_badge) + ' flex-shrink-0"><span class="status-dot"></span><span>' + escapeHtml(data.status_label) + '</span></span>';

        scanList.prepend(row);
        if (!existingRow) {
            scanCount.textContent = String(parseInt(scanCount.textContent || '0', 10) + 1);
        }
    }

    async function submitPayload(payload, method) {
        if (!payload || isSubmitting) return;
        isSubmitting = true;
        try {
            const resp = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    payload: payload.trim(),
                    mode: selectedMode(),
                    method: method,
                }),
            });
            const data = await resp.json();
            playBeep(resp.ok);
            renderResult(resp.ok, data);
        } catch (err) {
            playBeep(false);
            renderResult(false, { message: 'Koneksi ke server gagal. Periksa jaringan.' });
        } finally {
            setTimeout(() => { isSubmitting = false; }, 1200);
        }
    }

    usbForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const val = usbInput.value.trim();
        usbInput.value = '';
        usbInput.focus();
        if (val) submitPayload(val, 'qr_scanner');
    });

    document.getElementById('tab-usb-btn').addEventListener('shown.bs.tab', function () {
        setTimeout(() => usbInput.focus(), 100);
    });

    async function startCamera(deviceId) {
        if (typeof Html5Qrcode === 'undefined') {
            camStatus.textContent = 'Library kamera gagal dimuat. Pastikan koneksi internet tersedia atau gunakan tab USB Scanner.';
            return;
        }
        camPlaceholder.classList.add('d-none');
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qr-reader');
        }
        try {
            const config = { fps: 10, qrbox: { width: 230, height: 230 } };
            await html5QrCode.start(
                deviceId || { facingMode: 'environment' },
                config,
                (decodedText) => {
                    const nowTs = Date.now();
                    if (decodedText === lastDecoded && (nowTs - lastDecodedAt) < 3000) {
                        return;
                    }
                    lastDecoded = decodedText;
                    lastDecodedAt = nowTs;
                    submitPayload(decodedText, 'qr_camera');
                },
                () => {}
            );
            camStatus.textContent = 'Kamera aktif — arahkan QR Code ke kotak pemindai.';
            btnStop.classList.remove('d-none');
            if (cameras.length > 1) btnSwitch.classList.remove('d-none');
        } catch (err) {
            camPlaceholder.classList.remove('d-none');
            camStatus.textContent = 'Gagal mengakses kamera: ' + (err && err.message ? err.message : err);
        }
    }

    async function stopCamera() {
        if (html5QrCode && html5QrCode.isScanning) {
            await html5QrCode.stop().catch(() => {});
        }
        camPlaceholder.classList.remove('d-none');
        btnStop.classList.add('d-none');
        btnSwitch.classList.add('d-none');
        camStatus.textContent = 'Kamera dimatikan.';
    }

    btnStart.addEventListener('click', async function () {
        if (typeof Html5Qrcode !== 'undefined' && cameras.length === 0) {
            cameras = await Html5Qrcode.getCameras().catch(() => []);
        }
        await startCamera(cameras[currentCamIdx]?.id);
    });

    btnStop.addEventListener('click', stopCamera);

    btnSwitch.addEventListener('click', async function () {
        if (cameras.length < 2) return;
        await stopCamera();
        currentCamIdx = (currentCamIdx + 1) % cameras.length;
        await startCamera(cameras[currentCamIdx].id);
    });
});
</script>
@endpush
