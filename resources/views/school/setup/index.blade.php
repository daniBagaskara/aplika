@extends('layouts.app')

@section('title', 'Setup cepat sekolah')

@section('content')
<div class="aplika-action-row">
    <div>
        <div class="aplika-page-subtitle">Siapkan struktur sekolah baru dalam 1 klik — aman dijalankan ulang tanpa menimpa atau menggandakan data yang sudah ada.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.help.index') }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-question-circle me-1"></i> Panduan Penggunaan
        </a>
        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-aplika-secondary">
            <i class="bi bi-grid me-1"></i> Dashboard
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-aplika">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title"><i class="bi bi-magic me-1 text-aplika-primary"></i> Generator Paket Awal 1-Klik</h2>
                <span class="plan-tag">Aman / Idempotent</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('school.setup.apply') }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">1. Pilih jenjang sekolah <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                @foreach($presets as $key => $preset)
                                    <div class="col-sm-6">
                                        <label class="border rounded-3 p-3 d-block h-100 cursor-pointer bg-white" style="cursor:pointer;">
                                            <div class="form-check m-0">
                                                <input class="form-check-input" type="radio" name="level" value="{{ $key }}" @checked(old('level', 'smp') === $key)>
                                                <span class="form-check-label fw-semibold d-block">{{ $preset['label'] }}</span>
                                                <span class="text-meta d-block mt-1">{{ $preset['description'] }}</span>
                                            </div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">Tahun ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="academic_year" value="{{ old('academic_year', $defaultYear) }}" class="form-control form-control-sm tabular-nums" placeholder="2026/2027" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Semester aktif <span class="text-danger">*</span></label>
                            <select name="active_semester" class="form-select form-select-sm" required>
                                <option value="ganjil" @selected(old('active_semester', 'ganjil') === 'ganjil')>Ganjil (Jul – Des)</option>
                                <option value="genap" @selected(old('active_semester') === 'genap')>Genap (Jan – Jun)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Jumlah rombel / tingkat</label>
                            <select name="classes_per_level" class="form-select form-select-sm">
                                @for($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected((int) old('classes_per_level', 2) === $i)>{{ $i }} rombel (mis. A{{ $i > 1 ? '–'.chr(64 + $i) : '' }})</option>
                                @endfor
                            </select>
                        </div>

                        <div class="col-6 col-md-6">
                            <label class="form-label">Hari masuk sekolah</label>
                            <select name="school_days_mode" class="form-select form-select-sm">
                                <option value="5days" @selected(old('school_days_mode', '5days') === '5days')>5 Hari (Senin – Jumat)</option>
                                <option value="6days" @selected(old('school_days_mode') === '6days')>6 Hari (Senin – Sabtu)</option>
                            </select>
                        </div>
                    </div>

                    <div class="border-top pt-3 mb-4">
                        <label class="form-label fw-semibold mb-2">2. Pilih komponen yang ingin dibuat otomatis</label>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_terms" id="c_terms" value="1" checked>
                                    <label class="form-check-label small" for="c_terms"><strong>Semester Ganjil &amp; Genap</strong> otomatis</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_holidays" id="c_holidays" value="1" checked>
                                    <label class="form-check-label small" for="c_holidays"><strong>Kalender Libur Nasional</strong> &amp; libur semester</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_subjects" id="c_subjects" value="1" checked>
                                    <label class="form-check-label small" for="c_subjects"><strong>Mata Pelajaran standar</strong> sesuai jenjang</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_classes" id="c_classes" value="1" checked>
                                    <label class="form-check-label small" for="c_classes"><strong>Kelas / Rombel awal</strong> (7A, 7B, dst.)</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_fee_types" id="c_fees" value="1" checked>
                                    <label class="form-check-label small" for="c_fees"><strong>Jenis Biaya SPP</strong> default (bisa diubah nanti)</label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="create_report_template" id="c_report" value="1" checked>
                                    <label class="form-check-label small" for="c_report"><strong>Template Raport</strong> Kurikulum Merdeka</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-aplika-primary w-100 py-2">
                        <i class="bi bi-stars me-1"></i> Terapkan Paket Awal Sekarang (1-Klik)
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-aplika">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="aplika-section-title">Checklist Persiapan Sekolah</h2>
                <span class="plan-tag tabular-nums">{{ $progress['completed'] }}/{{ $progress['total'] }} ({{ $progress['percent'] }}%)</span>
            </div>
            <div class="card-body pb-2">
                <div class="quota-progress mb-2" style="height: 8px;">
                    <div class="quota-progress-bar" style="width: {{ $progress['percent'] }}%;"></div>
                </div>
                <div class="text-meta mb-2">Ikuti urutan ini agar semua menu terhubung tanpa bingung.</div>
            </div>
            <div class="aplika-list-divider">
                @foreach($progress['steps'] as $step)
                    <div class="aplika-list-row d-flex justify-content-between align-items-start gap-2">
                        <div class="d-flex gap-2 min-w-0">
                            <i class="bi {{ $step['done'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} mt-1 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <div class="fw-semibold small {{ $step['done'] ? 'text-muted text-decoration-line-through' : '' }}">{{ $step['title'] }}</div>
                                <div class="text-meta">{{ $step['count_label'] }}</div>
                                @unless($step['done'])
                                    <div class="text-meta mt-1">{{ $step['description'] }}</div>
                                @endunless
                            </div>
                        </div>
                        @unless($step['done'])
                            <a href="{{ $step['url'] }}" class="btn btn-sm btn-aplika-secondary flex-shrink-0">{{ $step['cta'] }}</a>
                        @endunless
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
