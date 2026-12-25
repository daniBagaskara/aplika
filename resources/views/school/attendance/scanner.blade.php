<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kiosk Scanner Absensi — {{ $school->name }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0F172A">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/aplika.css') }}?v={{ filemtime(public_path('assets/css/aplika.css')) }}">
    <style>
        body.kiosk-body {
            background: #F1F5F9;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
        }
        .kiosk-topbar {
            background: linear-gradient(135deg, #0F172A 0%, #132544 65%, #0D4F5C 100%);
            color: #FFFFFF;
            padding: 0.75rem 1.25rem;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.16);
        }
        .kiosk-logo {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            object-fit: cover;
            background: #FFFFFF;
            padding: 2px;
        }
        .kiosk-clock {
            font-size: clamp(1.35rem, 2.4vw, 2rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .kiosk-main {
            flex: 1;
            padding: 1rem 1.25rem 1.5rem;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }
        .kiosk-camera-stage {
            background: #0B1120;
            border-radius: 16px;
            min-height: 360px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .kiosk-spotlight {
            border-radius: 16px;
            transition: border-color 0.25s ease, box-shadow 0.25s ease;
            border: 2px solid #E2E8F0;
        }
        .kiosk-spotlight.state-success {
            border-color: #0D9488;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
        }
        .kiosk-spotlight.state-warning {
            border-color: #D97706;
            box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.14);
        }
        .kiosk-spotlight.state-danger {
            border-color: #DC2626;
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
        }
        .kiosk-pulse-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #10B981;
            display: inline-block;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.22);
        }
        .kiosk-mode-group .btn-outline-light {
            border-color: rgba(255, 255, 255, 0.28);
            color: rgba(255, 255, 255, 0.85);
        }
        .kiosk-mode-group .btn-check:checked + .btn-outline-light {
            background: #0D9488;
            border-color: #0D9488;
            color: #FFFFFF;
            font-weight: 600;
        }
        .kiosk-stat-pill {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 0.65rem 0.9rem;
        }
    </style>
</head>
<body class="kiosk-body">
@php
    $presentTodayCount = $recentScans->where('status', \App\Models\Attendance::STATUS_PRESENT)->count();
    $lateTodayCount = $recentScans->where('status', \App\Models\Attendance::STATUS_LATE)->count();
    $checkoutTodayCount = $recentScans->whereNotNull('check_out_at')->count();
@endphp

<header class="kiosk-topbar">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <img src="{{ $school->logoUrl() ?? asset('assets/images/aplika-logo.jpg') }}" alt="{{ $school->name }}" class="kiosk-logo flex-shrink-0">
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-truncate">{{ $school->name }}</span>
                    <span class="badge bg-teal text-white" style="background-color:#0D9488;">KIOSK QR</span>
                </div>
                <div class="small opacity-75 tabular-nums text-truncate">
                    Batas Masuk: Siswa {{ $school->attendanceInCutoff('student') }} &middot; Guru {{ $school->attendanceInCutoff('teacher') }}
                    &middot; Petugas: {{ auth()->user()->name }}
                </div>
            </div>
        </div>

        <div class="text-center d-none d-lg-block">
            <div class="kiosk-clock js-live-clock">--:--:--</div>
            <div class="small opacity-75 js-live-date mt-1"></div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm kiosk-mode-group" role="group" aria-label="Mode absensi">
                <input type="radio" class="btn-check" name="scan_mode" id="mode_auto" value="auto" checked>
                <label class="btn btn-outline-light" for="mode_auto">Otomatis</label>

                <input type="radio" class="btn-check" name="scan_mode" id="mode_in" value="check_in">
                <label class="btn btn-outline-light" for="mode_in">Masuk</label>

                <input type="radio" class="btn-check" name="scan_mode" id="mode_out" value="check_out">
                <label class="btn btn-outline-light" for="mode_out">Pulang</label>
            </div>

            <div class="form-check form-switch m-0 px-2 py-1 rounded-2" style="background:rgba(255,255,255,.1);">
                <input class="form-check-input ms-0 me-1" type="checkbox" id="toggle-voice-tts" checked>
                <label class="form-check-label small text-white" for="toggle-voice-tts" title="Ucapkan nama saat scan berhasil">Suara</label>
            </div>

            <button type="button" id="btn-kiosk-fullscreen" class="btn btn-sm btn-outline-light" title="Layar penuh">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>

            <a href="{{ route('school.attendance.index') }}" class="btn btn-sm btn-light fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>
</header>

<main class="kiosk-main">
    @if($holidayStatus['is_day_off'])
        <div class="alert-aplika alert-aplika-warning mb-3">
            <div>
                <i class="bi bi-calendar-event me-2"></i>
                <strong>Hari Libur:</strong> {{ $holidayStatus['label'] }}. Scan tetap diperbolehkan untuk kegiatan khusus.
            </div>
        </div>
    @endif

    <div class="d-flex d-lg-none justify-content-between align-items-center bg-white border rounded-3 px-3 py-2 mb-3">
        <span class="small text-muted js-live-date"></span>
        <span class="fw-bold fs-5 tabular-nums js-live-clock text-aplika-primary">--:--:--</span>
    </div>

    <div class="row g-3">
        <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="card card-aplika border-0 shadow-sm">
                <div class="card-body p-3">
                    <ul class="nav nav-pills nav-fill mb-3 gap-2" id="scannerTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold" id="tab-camera-btn" data-bs-toggle="pill" data-bs-target="#tab-camera" type="button" role="tab">
                                <i class="bi bi-camera-video me-1"></i> Kamera HP / Webcam
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold" id="tab-usb-btn" data-bs-toggle="pill" data-bs-target="#tab-usb" type="button" role="tab">
                                <i class="bi bi-upc-scan me-1"></i> USB / Bluetooth 2D Scanner
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab-camera" role="tabpanel">
                            <div class="kiosk-camera-stage mb-3">
                                <div id="qr-reader" style="width: 100%;"></div>
                                <div id="camera-placeholder" class="p-4 text-center text-white">
                                    <i class="bi bi-qr-code-scan display-3 d-block mb-3 opacity-75"></i>
                                    <div class="fw-semibold fs-5 mb-1">Siap Memindai QR Absensi</div>
                                    <div class="small opacity-75 mb-4">Arahkan QR dari layar HP siswa{{ auth()->user()->hasRole('school_admin', 'principal') ? ' atau guru' : '' }} ke kamera.</div>
                                    <button type="button" id="btn-start-camera" class="btn btn-aplika-primary px-4 py-2">
                                        <i class="bi bi-camera-video me-2"></i> Aktifkan Kamera
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="small text-muted d-flex align-items-center gap-2">
                                    <span class="kiosk-pulse-dot" id="camera-dot" style="background:#94A3B8;box-shadow:none;"></span>
                                    <span id="camera-status">Kamera belum aktif.</span>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" id="btn-switch-camera" class="btn btn-sm btn-aplika-secondary d-none">
                                        <i class="bi bi-arrow-repeat me-1"></i> Ganti Kamera
                                    </button>
                                    <button type="button" id="btn-stop-camera" class="btn btn-sm btn-outline-danger d-none">
                                        <i class="bi bi-stop-circle me-1"></i> Matikan Kamera
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tab-usb" role="tabpanel">
                            <div class="p-4 rounded-4 bg-light border text-center mb-3">
                                <i class="bi bi-upc-scan display-4 text-aplika-primary d-block mb-2"></i>
                                <div class="fw-bold fs-5 mb-1">Mode Hardware Scanner (Plug &amp; Play)</div>
                                <div class="small text-muted mb-3">Colokkan 2D QR Scanner USB/Bluetooth. Kursor otomatis terkunci di kolom bawah — arahkan ke layar HP, scan otomatis tercatat &lt; 0,5 detik.</div>
                                <form id="usb-scan-form" autocomplete="off" class="mx-auto" style="max-width: 520px;">
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-white"><span class="kiosk-pulse-dot"></span></span>
                                        <input type="text" id="usb-scan-input" class="form-control tabular-nums" placeholder="Siap menerima scan QR...">
                                        <button type="submit" class="btn btn-aplika-primary px-4">Proses</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-2">
                <div class="col-6 col-sm-3">
                    <div class="kiosk-stat-pill">
                        <div class="text-meta">Total Scan</div>
                        <div class="fs-4 fw-bold tabular-nums" id="stat-total-scan">{{ $recentScans->count() }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="kiosk-stat-pill">
                        <div class="text-meta">Tepat Waktu</div>
                        <div class="fs-4 fw-bold text-success tabular-nums" id="stat-present-scan">{{ $presentTodayCount }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="kiosk-stat-pill">
                        <div class="text-meta">Terlambat</div>
                        <div class="fs-4 fw-bold text-warning tabular-nums" id="stat-late-scan">{{ $lateTodayCount }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="kiosk-stat-pill">
                        <div class="text-meta">Sudah Pulang</div>
                        <div class="fs-4 fw-bold text-primary tabular-nums" id="stat-checkout-scan">{{ $checkoutTodayCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="card card-aplika kiosk-spotlight bg-white shadow-sm" id="scan-result-card">
                <div class="card-body text-center py-4 px-3" id="scan-result-body">
                    <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 96px; height: 96px;">
                        <i class="bi bi-qr-code text-muted display-6"></i>
                    </div>
                    <div class="fw-semibold fs-5">Menunggu Pemindaian QR</div>
                    <div class="text-meta-sm mt-1">Foto profil, nama, kelas, dan status kehadiran akan tampil besar di sini.</div>
                </div>
            </div>

            <div class="card card-aplika border-0 shadow-sm flex-grow-1">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h2 class="aplika-section-title mb-0">Log Scan Hari Ini</h2>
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
</main>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/aplika.js') }}?v={{ filemtime(public_path('assets/js/aplika.js')) }}"></script>
<script src="{{ asset('assets/vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const scanUrl = @json(route('school.attendance.scanner.scan'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const resultCard = document.getElementById('scan-result-card');
    const resultBody = document.getElementById('scan-result-body');
    const scanList = document.getElementById('today-scan-list');
    const scanCount = document.getElementById('today-scan-count');
    const statTotal = document.getElementById('stat-total-scan');
    const statPresent = document.getElementById('stat-present-scan');
    const statLate = document.getElementById('stat-late-scan');
    const statCheckout = document.getElementById('stat-checkout-scan');
    const usbForm = document.getElementById('usb-scan-form');
    const usbInput = document.getElementById('usb-scan-input');
    const voiceToggle = document.getElementById('toggle-voice-tts');
    const fsBtn = document.getElementById('btn-kiosk-fullscreen');

    const btnStart = document.getElementById('btn-start-camera');
    const btnStop = document.getElementById('btn-stop-camera');
    const btnSwitch = document.getElementById('btn-switch-camera');
    const camPlaceholder = document.getElementById('camera-placeholder');
    const camStatus = document.getElementById('camera-status');
    const camDot = document.getElementById('camera-dot');

    let html5QrCode = null;
    let cameras = [];
    let currentCamIdx = 0;
    let isSubmitting = false;
    let lastDecoded = '';
    let lastDecodedAt = 0;

    if (fsBtn) {
        fsBtn.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.().catch(() => {});
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        });
    }

    function playBeep(success) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = success ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(success ? 880 : 280, ctx.currentTime);
            gain.gain.setValueAtTime(0.16, ctx.currentTime);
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

    function bump(el) {
        if (!el) return;
        el.textContent = String(parseInt(el.textContent || '0', 10) + 1);
    }

    function renderResult(ok, data) {
        resultCard.classList.remove('state-success', 'state-warning', 'state-danger');
        if (!ok) {
            resultCard.classList.add('state-danger');
            resultBody.innerHTML =
                '<div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:88px;height:88px;">' +
                '<i class="bi bi-x-lg text-danger display-6"></i></div>' +
                '<div class="fw-bold fs-5 text-danger mb-1">Pemindaian Ditolak</div>' +
                '<div class="small text-muted">' + escapeHtml(data.message || 'Scan gagal.') + '</div>';
            return;
        }

        resultCard.classList.add(data.status === 'late' ? 'state-warning' : 'state-success');

        const ringColor = data.status === 'late' ? '#D97706' : '#0D9488';
        const photoHtml = data.photo_url
            ? '<img src="' + escapeHtml(data.photo_url) + '" alt="Foto" class="rounded-circle object-fit-cover mb-3 shadow-sm" style="width:124px;height:124px;border:4px solid ' + ringColor + ';">'
            : '<div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 border" style="width:124px;height:124px;border-color:' + ringColor + ' !important;"><i class="bi bi-person fs-1 text-muted"></i></div>';

        const holidayHtml = data.holiday_warning
            ? '<div class="small text-warning mt-2">' + escapeHtml(data.holiday_warning) + '</div>'
            : '';

        resultBody.innerHTML =
            photoHtml +
            '<div class="fw-bold fs-3 lh-sm mb-1">' + escapeHtml(data.name) + '</div>' +
            '<div class="text-meta mb-3">' + escapeHtml(data.meta) + '</div>' +
            '<div class="mb-2"><span class="status-pill ' + escapeHtml(data.status_badge) + ' px-3 py-1 fs-6"><span class="status-dot"></span><span>' + escapeHtml(data.status_label) + '</span></span></div>' +
            '<div class="fw-semibold text-success">' + escapeHtml(data.message) + '</div>' +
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
            bump(scanCount);
            bump(statTotal);
            if (data.status === 'late') bump(statLate);
            else if (data.status === 'present') bump(statPresent);
        }
        if (data.action === 'check_out') {
            bump(statCheckout);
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
            camStatus.textContent = 'Library kamera gagal dimuat. Gunakan tab USB Scanner.';
            return;
        }
        camPlaceholder.classList.add('d-none');
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qr-reader');
        }
        try {
            const config = { fps: 12, qrbox: { width: 250, height: 250 } };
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
            camStatus.textContent = 'Kamera aktif — siap memindai QR Code.';
            if (camDot) {
                camDot.style.background = '#10B981';
                camDot.style.boxShadow = '0 0 0 4px rgba(16, 185, 129, 0.22)';
            }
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
        if (camDot) {
            camDot.style.background = '#94A3B8';
            camDot.style.boxShadow = 'none';
        }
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
</body>
</html>
