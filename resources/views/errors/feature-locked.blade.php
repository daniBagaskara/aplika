@extends('layouts.app')

@section('title', 'Fitur terkunci')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-lg-6">
        <div class="card card-aplika">
            <div class="card-body p-4 p-md-5 text-center">
                <div class="mb-3">
                    <span class="status-pill status-warning">
                        <span class="status-dot"></span>
                        <span>Paket {{ ucfirst(strtolower($featureMeta['min_plan'] ?? 'pro')) }}</span>
                    </span>
                </div>
                <h2 class="aplika-page-title mb-2">{{ $featureMeta['label'] ?? 'Fitur Portal Siswa' }}</h2>
                <p class="text-meta-sm mx-auto mb-4">{{ $message }}</p>
                <a href="{{ route('dashboard') }}" class="btn btn-aplika-primary">Kembali ke dashboard</a>
            </div>
        </div>
    </div>
</div>
@endsection
