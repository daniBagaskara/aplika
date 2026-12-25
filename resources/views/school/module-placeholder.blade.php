@extends('layouts.app')

@section('title', $meta['title'])

@section('content')
<div class="aplika-form-container">
    <div class="card card-aplika">
        <div class="card-body p-4 p-md-5">
            <div class="mb-3">
                <span class="status-pill status-active">
                    <span class="status-dot"></span>
                    <span>Akses paket {{ $school->plan?->name ?? '-' }} aktif</span>
                </span>
            </div>
            <p class="text-meta-sm mb-4">{{ $meta['description'] }}</p>
            <div class="info-callout info-callout-neutral">
                Kerangka akses paket untuk modul ini sudah aktif. Alur kerja lengkap dijadwalkan pada <strong>{{ $meta['phase'] }}</strong>.
            </div>
        </div>
    </div>
</div>
@endsection
