@extends('layouts.app')

@section('title', $event->title)

@section('content')
<div class="aplika-action-row">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="plan-tag">{{ $event->typeLabel() }}</span>
        <span class="tabular-nums text-meta-sm">{{ $event->start_date->format('d M') }} &ndash; {{ $event->end_date->format('d M Y') }}</span>
        <span class="status-pill {{ $event->is_published ? 'status-active' : 'status-neutral' }}">
            <span class="status-dot"></span><span>{{ $event->is_published ? 'Terbit' : 'Draft' }}</span>
        </span>
        @if($event->require_paid_bills)
            <span class="status-pill status-warning"><span class="status-dot"></span><span>Cek SPP</span></span>
        @endif
    </div>
    <a href="{{ route('school.exams.index') }}" class="btn btn-aplika-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<!-- Ringkasan Kapasitas -->
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-clock"></i><span>Sesi ujian</span></div>
                <div class="kpi-value">{{ $event->sessions->count() }}</div>
                <div class="kpi-meta">Pembagian waktu</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-door-open"></i><span>Ruang ujian</span></div>
                <div class="kpi-value">{{ $event->rooms->count() }}</div>
                <div class="kpi-meta tabular-nums">Kapasitas total {{ $totalCapacity }} kursi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-person-badge"></i><span>Kartu terbit</span></div>
                <div class="kpi-value">{{ $cards->count() }}</div>
                <div class="kpi-meta tabular-nums">{{ $placedCount }} sudah ber-ruang</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-aplika h-100">
            <div class="card-body">
                <div class="kpi-label"><i class="bi bi-calendar3"></i><span>Jadwal &amp; pengawas</span></div>
                <div class="kpi-value">{{ $event->schedules->count() }}</div>
                <div class="kpi-meta tabular-nums">{{ $event->proctorAssignments->count() }} penugasan pengawas</div>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->isSchoolAdmin())
    <!-- Pengaturan & Terbitkan Manual -->
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('school.exams.settings', $event) }}" class="card card-aplika h-100">
                @csrf @method('PATCH')
                <div class="card-header"><h2 class="aplika-section-title">Pengaturan kartu</h2></div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <label class="form-check-label text-meta-sm"><input type="checkbox" name="is_published" value="1" class="form-check-input me-1" @checked($event->is_published)>Terbitkan ke portal siswa</label>
                        <label class="form-check-label text-meta-sm"><input type="checkbox" name="require_paid_bills" value="1" class="form-check-input me-1" @checked($event->require_paid_bills)>Wajib bebas tunggakan SPP</label>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="card_note" value="{{ $event->card_note }}" class="form-control form-control-sm" placeholder="Catatan di kartu ujian (opsional)">
                    </div>
                    <button type="submit" class="btn btn-sm btn-aplika-primary">Simpan pengaturan</button>
                </div>
            </form>
        </div>

        <div class="col-lg-6">
            <form method="POST" action="{{ route('school.exams.auto-distribute', $event) }}" class="card card-aplika h-100">
                @csrf
                <div class="card-header"><h2 class="aplika-section-title">Distribusi ruang &amp; sesi otomatis</h2></div>
                <div class="card-body row g-2 align-items-end">
                    <div class="col-sm-5">
                        <label class="form-label">Target peserta</label>
                        <select name="class_id" class="form-select form-select-sm">
                            <option value="">Semua siswa target</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Strategi</label>
                        <select name="strategy" class="form-select form-select-sm">
                            <option value="interleaved">Selang-seling</option>
                            <option value="sequential">Urut kelas</option>
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-sm btn-aplika-primary w-100">Bagi otomatis</button>
                    </div>
                    <div class="col-12 mt-1">
                        <label class="form-check-label text-meta">
                            <input type="checkbox" name="overwrite_existing" value="1" class="form-check-input me-1" checked>
                            Atur ulang penempatan ruang/sesi kartu yang sudah ada
                        </label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Sesi & Ruang -->
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card card-aplika h-100">
                <div class="card-header"><h2 class="aplika-section-title">Sesi ujian</h2></div>
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('school.exams.sessions.store', $event) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-5">
                            <label class="form-label">Nama sesi</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Sesi 1" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label">Mulai (24j)</label>
                            <input type="text" name="start_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="07:30" title="Format 24 jam (HH:MM), contoh 07:30" class="form-control form-control-sm tabular-nums js-time-24h" value="07:30" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label">Selesai (24j)</label>
                            <input type="text" name="end_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="09:30" title="Format 24 jam (HH:MM), contoh 09:30" class="form-control form-control-sm tabular-nums js-time-24h" value="09:30" required>
                        </div>
                        <div class="col-1 d-grid">
                            <button type="submit" class="btn btn-sm btn-aplika-primary" title="Tambah sesi">+</button>
                        </div>
                    </form>
                </div>
                @if($event->sessions->isEmpty())
                    <div class="card-body text-meta-sm text-center py-3">Belum ada sesi. Tambahkan jika ujian dibagi menjadi beberapa gelombang waktu.</div>
                @else
                    <div class="aplika-list-divider">
                        @foreach($event->sessions as $ses)
                            <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $ses->name }}</div>
                                    <div class="text-meta tabular-nums">{{ $ses->timeRangeLabel() }}</div>
                                </div>
                                <form method="POST" action="{{ route('school.exams.sessions.destroy', [$event, $ses]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-aplika h-100">
                <div class="card-header"><h2 class="aplika-section-title">Ruang ujian &amp; kapasitas</h2></div>
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('school.exams.rooms.store', $event) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-5">
                            <label class="form-label">Nama ruang</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="R. Ujian 01" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label">Kapasitas</label>
                            <input type="number" name="capacity" class="form-control form-control-sm tabular-nums" value="30" min="1" max="500" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="Lt. 2">
                        </div>
                        <div class="col-1 d-grid">
                            <button type="submit" class="btn btn-sm btn-aplika-primary" title="Tambah ruang">+</button>
                        </div>
                    </form>
                </div>
                @if($event->rooms->isEmpty())
                    <div class="card-body text-meta-sm text-center py-3">Belum ada ruang ujian.</div>
                @else
                    <div class="aplika-list-divider">
                        @foreach($event->rooms as $rm)
                            <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $rm->name }} <span class="text-meta fw-normal tabular-nums">&middot; {{ $rm->capacity }} kursi</span></div>
                                    <div class="text-meta">{{ $rm->location ?: 'Lokasi belum diisi' }}</div>
                                </div>
                                <form method="POST" action="{{ route('school.exams.rooms.destroy', [$event, $rm]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

<!-- Cetak Massal Administrasi Ujian -->
<div class="card card-aplika mb-3">
    <div class="card-header"><h2 class="aplika-section-title">Cetak massal administrasi ujian PDF</h2></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-lg-5 pe-lg-4">
                <div class="fw-semibold mb-2">Kartu peserta massal <span class="text-meta fw-normal">(2 kartu / A4)</span></div>
                <form method="GET" action="{{ route('school.exams.cards.bulk-pdf', $event) }}" target="_blank" class="row g-2 align-items-end">
                    <div class="col-sm-4">
                        <label class="form-label">Kelas</label>
                        <select name="class_id" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Ruang</label>
                        <select name="exam_room_id" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($event->rooms as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Sesi</label>
                        <select name="exam_session_id" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($event->sessions as $ses)
                                <option value="{{ $ses->id }}">{{ $ses->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-aplika-secondary">
                            <i class="bi bi-printer me-1"></i> Cetak kartu massal
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-7">
                <div class="fw-semibold mb-2">Per ruang &amp; sesi <span class="text-meta fw-normal">(Daftar hadir, Kartu meja, Berita acara)</span></div>
                @if($event->rooms->isEmpty())
                    <div class="text-meta-sm">Tambahkan ruang ujian terlebih dahulu untuk mencetak administrasi ruang.</div>
                @else
                    <form method="GET" target="_blank" class="row g-2 align-items-end">
                        <div class="col-6 col-sm-3">
                            <label class="form-label">Ruang <span class="text-danger">*</span></label>
                            <select name="exam_room_id" class="form-select form-select-sm" required>
                                @foreach($event->rooms as $rm)
                                    <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label">Sesi</label>
                            <select name="exam_session_id" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                @foreach($event->sessions as $ses)
                                    <option value="{{ $ses->id }}">{{ $ses->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="exam_date" class="form-control form-control-sm tabular-nums" value="{{ $event->start_date->toDateString() }}">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label">Mapel</label>
                            <select name="subject_id" class="form-select form-select-sm">
                                <option value="">-</option>
                                @foreach($subjects as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" formaction="{{ route('school.exams.attendance-sheet-pdf', $event) }}" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-card-checklist me-1"></i> Daftar hadir
                            </button>
                            <button type="submit" formaction="{{ route('school.exams.desk-cards-pdf', $event) }}" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-grid-3x2 me-1"></i> Kartu meja
                            </button>
                            <button type="submit" formaction="{{ route('school.exams.minutes-pdf', $event) }}" class="btn btn-sm btn-aplika-secondary">
                                <i class="bi bi-file-earmark-text me-1"></i> Berita acara
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Penugasan Pengawas (per Tanggal + Sesi + Ruang) -->
<div class="card card-aplika mb-3">
    <div class="card-header"><h2 class="aplika-section-title">Pengawas ujian <span class="text-meta fw-normal">(per tanggal, sesi &amp; ruang)</span></h2></div>
    @if(auth()->user()->isSchoolAdmin() && $event->sessions->isNotEmpty() && $event->rooms->isNotEmpty())
        <div class="card-body border-bottom">
            <form method="POST" action="{{ route('school.exams.proctors.store', $event) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-6 col-md-2">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="exam_date" class="form-control form-control-sm tabular-nums" value="{{ $event->start_date->toDateString() }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Sesi</label>
                    <select name="exam_session_id" class="form-select form-select-sm" required>
                        @foreach($event->sessions as $ses)
                            <option value="{{ $ses->id }}">{{ $ses->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Ruang</label>
                    <select name="exam_room_id" class="form-select form-select-sm" required>
                        @foreach($event->rooms as $rm)
                            <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Guru pengawas</label>
                    <select name="teacher_id" class="form-select form-select-sm" required>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <label class="form-label">Peran</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="utama">Utama</option>
                        <option value="pendamping">Pendamping</option>
                    </select>
                </div>
                <div class="col-4 col-md-1 d-grid">
                    <button type="submit" class="btn btn-sm btn-aplika-primary">Tambah</button>
                </div>
            </form>
        </div>
    @endif

    @if($event->proctorAssignments->isEmpty())
        <div class="card-body text-center py-3 text-meta-sm">
            @if($event->sessions->isEmpty() || $event->rooms->isEmpty())
                Tambahkan sesi dan ruang ujian terlebih dahulu untuk menugaskan pengawas.
            @else
                Belum ada pengawas ditugaskan.
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-aplika">
                <thead><tr><th>Tanggal</th><th>Sesi</th><th>Ruang</th><th>Guru pengawas</th><th>Peran</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @foreach($event->proctorAssignments as $pa)
                    <tr>
                        <td class="tabular-nums">{{ $pa->exam_date->format('d M Y') }}</td>
                        <td>{{ $pa->session?->displayLabel() ?? '-' }}</td>
                        <td>{{ $pa->room?->name ?? '-' }}</td>
                        <td class="fw-semibold">{{ $pa->teacher?->full_name ?? '-' }}</td>
                        <td><span class="plan-tag">{{ $pa->roleLabel() }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->isSchoolAdmin())
                                <form method="POST" action="{{ route('school.exams.proctors.destroy', [$event, $pa]) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Jadwal Ujian -->
<div class="card card-aplika mb-3">
    <div class="card-header"><h2 class="aplika-section-title">Jadwal ujian</h2></div>
    @if(auth()->user()->isSchoolAdmin())
        <div class="card-body border-bottom">
            <form method="POST" action="{{ route('school.exams.schedules.store', $event) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Mapel</label>
                    <select name="subject_id" class="form-select form-select-sm" required>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Sesi (opsional)</label>
                    <select name="exam_session_id" class="form-select form-select-sm">
                        <option value="">-</option>
                        @foreach($event->sessions as $ses)
                            <option value="{{ $ses->id }}">{{ $ses->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Kelas</label>
                    <select name="class_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="exam_date" class="form-control form-control-sm tabular-nums" value="{{ $event->start_date->toDateString() }}" required>
                </div>
                <div class="col-3 col-md-1">
                    <label class="form-label">Mulai</label>
                    <input type="text" name="start_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="08:00" title="Format 24 jam (HH:MM)" class="form-control form-control-sm tabular-nums js-time-24h" value="08:00" required>
                </div>
                <div class="col-3 col-md-1">
                    <label class="form-label">Selesai</label>
                    <input type="text" name="end_time" inputmode="numeric" maxlength="5" pattern="^([01][0-9]|2[0-3]):[0-5][0-9]$" placeholder="09:30" title="Format 24 jam (HH:MM)" class="form-control form-control-sm tabular-nums js-time-24h" value="09:30" required>
                </div>
                <div class="col-12 col-md-1 d-grid">
                    <button type="submit" class="btn btn-sm btn-aplika-primary">Tambah</button>
                </div>
            </form>
        </div>
    @endif

    @if($event->schedules->isEmpty())
        <div class="card-body text-center py-4 text-meta-sm">Belum ada jadwal ujian.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika">
                <thead><tr><th>Tanggal</th><th>Sesi / jam</th><th>Mata pelajaran</th><th>Kelas</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @foreach($event->schedules as $sch)
                    <tr>
                        <td class="tabular-nums">{{ $sch->exam_date->format('d M Y') }}</td>
                        <td class="tabular-nums">
                            @if($sch->session)
                                <span class="plan-tag me-1">{{ $sch->session->name }}</span>
                            @endif
                            {{ $sch->start_time }} &ndash; {{ $sch->end_time }}
                        </td>
                        <td class="fw-semibold">{{ $sch->subject?->name }}</td>
                        <td>{{ $sch->academicClass?->name ?? 'Semua' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->isSchoolAdmin())
                                <form method="POST" action="{{ route('school.exams.schedules.destroy', [$event, $sch]) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost text-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($event->schedules as $sch)
                <div class="aplika-list-row">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold">{{ $sch->subject?->name }}</div>
                            <div class="text-meta tabular-nums">{{ $sch->exam_date->format('d M Y') }} &middot; {{ $sch->start_time }} &ndash; {{ $sch->end_time }}</div>
                            <div class="text-meta">{{ $sch->academicClass?->name ?? 'Semua' }} {{ $sch->session ? '· '.$sch->session->name : '' }}</div>
                        </div>
                        @if(auth()->user()->isSchoolAdmin())
                            <form method="POST" action="{{ route('school.exams.schedules.destroy', [$event, $sch]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-ghost text-danger">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Daftar Kartu Peserta -->
<div class="card card-aplika">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="aplika-section-title tabular-nums mb-0">Kartu peserta ({{ $cards->count() }})</h2>
        @if(auth()->user()->isSchoolAdmin())
            <form method="POST" action="{{ route('school.exams.issue-cards', $event) }}" class="d-flex flex-wrap gap-2 align-items-center">
                @csrf
                <input type="text" name="default_room" class="form-control form-control-sm" style="width: 140px;" placeholder="Ruang manual">
                <button type="submit" class="btn btn-sm btn-aplika-secondary">Terbitkan manual</button>
            </form>
        @endif
    </div>
    @if($cards->isEmpty())
        <div class="card-body text-center py-4 text-meta-sm">Belum ada kartu peserta diterbitkan.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table table-aplika js-datatable">
                <thead><tr><th>No. peserta</th><th>Nama</th><th>Kelas</th><th>Sesi</th><th>Ruang / kursi</th><th class="text-end no-sort">Aksi</th></tr></thead>
                <tbody>
                @foreach($cards as $c)
                    <tr>
                        <td class="tabular-nums fw-semibold">{{ $c->participant_number }}</td>
                        <td class="fw-medium">{{ $c->student?->full_name }}</td>
                        <td>{{ $c->student?->academicClass?->name ?? '-' }}</td>
                        <td class="tabular-nums">{{ $c->session ? $c->session->displayLabel() : '-' }}</td>
                        <td class="tabular-nums">{{ $c->examRoom?->name ?? $c->room ?? '-' }} / {{ $c->seat_number ?? '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('school.exams.cards.pdf', $c) }}" target="_blank" class="btn-ghost">PDF</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="aplika-list-divider d-md-none">
            @foreach($cards as $c)
                <div class="aplika-list-row d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $c->student?->full_name }}</div>
                        <div class="text-meta tabular-nums">{{ $c->participant_number }} &middot; {{ $c->session?->name ?? 'Tanpa sesi' }} &middot; {{ $c->examRoom?->name ?? $c->room ?? '-' }}/{{ $c->seat_number ?? '-' }}</div>
                    </div>
                    <a href="{{ route('school.exams.cards.pdf', $c) }}" target="_blank" class="btn-ghost">PDF</a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
