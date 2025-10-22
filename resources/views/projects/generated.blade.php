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
            <a href="{{ route('projects.random') }}" class="btn btn-outline-secondary" data-loading="page">
            🎲 مشروع آخر
            </a>
            <a href="{{ route('tests.create') }}" class="btn btn-primary">🧪 إجراء الاختبار</a>

           {{-- زر حفظ المشروع --}}
            <form action="{{ route('projects.save') }}" method="POST" class="ms-auto" data-loading="overlay">
                @csrf
                <input type="hidden" name="title"         value="{{ $project['title'] }}">
                <input type="hidden" name="description"   value="{{ $project['description'] }}">
                <input type="hidden" name="duration_days" value="{{ $project['duration_days'] }}">
                <input type="hidden" name="rationale"     value="{{ $project['rationale'] ?? '' }}">
                {{-- يفضّل إرسالها كمصفوفة --}}
                @foreach(($project['features'] ?? []) as $feat)
                <input type="hidden" name="features[]" value="{{ $feat }}">
                @endforeach
                @if(!empty($project['req_id']))
                <input type="hidden" name="req_id" value="{{ $project['req_id'] }}">
                @endif

                <button type="submit" class="btn btn-success d-inline-flex align-items-center" data-loading="btn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" data-spinner role="status" aria-hidden="true"></span>
                    💾 حفظ المشروع
                </button>
            </form>

        </div>

        <div class="mt-3">
            <small class="text-muted">المصدر: {{ $project['_source'] }}</small>
        </div>
    </div>
</div>
@endsection
