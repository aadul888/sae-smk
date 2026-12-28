@extends('layouts.dashboard')

@section('title', 'Kedisiplinan Siswa (Tata Tertib, Poin, Pembinaan & Pemanggilan) — SAE')
@section('dash_title', 'Kedisiplinan Siswa')

@push('styles')
    @include('dashboard.kesiswaan.partials.kedisiplinan-styles')
@endpush

@section('content')
    @include('dashboard.kesiswaan.partials.kedisiplinan-header')
    @include('dashboard.kesiswaan.partials.kedisiplinan-tabs')
    </div>

    @include('dashboard.kesiswaan.partials.kedisiplinan-modals')

    {{-- Pass chart data for JS --}}
    <script id="kedisiplinanChartData" type="application/json">
        {!! json_encode([
            'activeTab' => $activeTab,
            'tren'      => $chartTren ?? null,
            'tingkat'   => $chartTingkat ?? null,
            'kategori'  => $chartKategori ?? null,
            'status'    => $chartStatus ?? null,
        ]) !!}
    </script>
@endsection
@push('scripts')
    <script
        src="{{ asset('js/kesiswaan-kedisiplinan.js') }}?v={{ file_exists(public_path('js/kesiswaan-kedisiplinan.js')) ? filemtime(public_path('js/kesiswaan-kedisiplinan.js')) : time() }}">
    </script>
@endpush
