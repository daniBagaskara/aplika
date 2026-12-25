@extends('layouts.app')

@section('title', 'Paket')

@section('content')
<div class="row g-3 mb-4">
    @foreach($plans as $plan)
        <div class="col-lg-4">
            <div class="card card-aplika h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h2 class="aplika-section-title">{{ $plan->name }}</h2>
                            <div class="text-meta">{{ $plan->code }}</div>
                        </div>
                        <span class="plan-tag tabular-nums">{{ $plan->schools_count }} sekolah</span>
                    </div>

                    @if($plan->description)
                        <p class="text-meta-sm mb-3">{{ $plan->description }}</p>
                    @endif

                    <div class="aplika-list-divider border-top border-bottom mb-3">
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Data siswa &amp; arsip</span>
                            <span class="fw-semibold tabular-nums">{{ $plan->max_students ? number_format($plan->max_students) : 'Tanpa batas' }}</span>
                        </div>
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Akun staf</span>
                            <span class="fw-semibold tabular-nums">{{ $plan->max_users ? number_format($plan->max_users) : 'Tanpa batas' }}</span>
                        </div>
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Portal siswa</span>
                            <span class="fw-semibold tabular-nums">
                                @if(! $plan->hasFeature('student_portal') || ($plan->max_student_accounts !== null && $plan->max_student_accounts === 0))
                                    Nonaktif
                                @elseif($plan->max_student_accounts === null)
                                    Tanpa batas
                                @else
                                    {{ number_format($plan->max_student_accounts) }} akun
                                @endif
                            </span>
                        </div>
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Bulanan</span>
                            <span class="fw-medium tabular-nums">Rp {{ number_format((float) $plan->monthly_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Semesteran</span>
                            <span class="fw-medium tabular-nums">Rp {{ number_format((float) $plan->semester_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="aplika-list-row px-0 py-2 d-flex justify-content-between">
                            <span class="text-meta-sm">Tahunan</span>
                            <span class="fw-medium tabular-nums">Rp {{ number_format((float) $plan->annual_price, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <a href="{{ route('super-admin.plans.edit', $plan) }}" class="btn btn-aplika-secondary w-100">Atur paket</a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card card-aplika">
    <div class="card-header">
        <h2 class="aplika-section-title">Matriks fitur</h2>
    </div>
    <div class="table-responsive d-none d-md-block">
        <table class="table table-aplika">
            <thead>
            <tr>
                <th>Modul</th>
                <th>Fitur</th>
                @foreach($plans as $plan)
                    <th class="text-center">{{ $plan->name }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @foreach($featureCatalog as $key => $meta)
                <tr>
                    <td class="text-muted fw-medium">{{ $meta['module'] }}</td>
                    <td class="fw-medium">{{ $meta['label'] }}</td>
                    @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->hasFeature($key))
                                <span class="status-pill status-active"><span class="status-dot"></span><span>Aktif</span></span>
                            @else
                                <span class="text-muted">&mdash;</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="aplika-list-divider d-md-none">
        @foreach($featureCatalog as $key => $meta)
            <div class="aplika-list-row">
                <div class="fw-medium mb-1">{{ $meta['label'] }}</div>
                <div class="text-meta mb-2">{{ $meta['module'] }}</div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($plans as $plan)
                        @if($plan->hasFeature($key))
                            <span class="status-pill status-active"><span class="status-dot"></span><span>{{ $plan->name }}</span></span>
                        @else
                            <span class="status-pill status-neutral"><span>{{ $plan->name }}</span></span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
