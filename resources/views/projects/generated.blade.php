@extends('layouts.app')

@section('title', 'مشروع مُولَّد')

@section('content')
<div class="col-md-10 offset-md-1" dir="rtl">
    @if(session('warn'))
        <div class="alert alert-warning">{{ session('warn') }}</div>
    @endif

    <div class="card shadow p-4 bg-white">
        <h3 class="mb-2">📦 {{ $project['title'] }}</h3>
        <p class="text-muted">{{ $project['description'] }}</p>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="fw-bold mb-2">⏳ المدّة</div>
                    <div>{{ $project['duration_days'] }} يومًا (≈ شهر)</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="fw-bold mb-2">🧭 الصعوبة</div>
                    <div>{{ $project['difficulty'] }} / 5</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="fw-bold mb-2">🧰 التقنيات المقترحة</div>
                    <ul class="mb-0">
                        @foreach($project['tech_stack'] as $t) <li>{{ $t }}</li> @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <h5>✨ الميزات المقترحة</h5>
            <ul>
                @foreach($project['features'] as $f) <li>{{ $f }}</li> @endforeach
            </ul>
        </div>

        @if(!empty($project['rationale']))
            <div class="mt-3">
                <h6>📌 لماذا هذا المشروع مناسب؟</h6>
                <p class="text-muted mb-0">{{ $project['rationale'] }}</p>
            </div>
        @endif

        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('projects.random') }}" class="btn btn-outline-secondary">🎲 مشروع آخر</a>
            <a href="{{ route('tests.create') }}" class="btn btn-primary">🧪 إجراء الاختبار</a>
        </div>

        <div class="mt-3">
            <small class="text-muted">المصدر: {{ $project['_source'] }}</small>
        </div>
    </div>
</div>
@endsection
