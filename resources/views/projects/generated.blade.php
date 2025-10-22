@extends('layouts.app')

@section('title', 'مشروع مُولَّد')

@section('content')
<div class="col-md-10 offset-md-1" dir="rtl">
    @if(session('warn'))
        <div class="alert alert-warning">{{ session('warn') }}</div>
    @endif

    @php
        // حمايات وفواصل
        $tech    = collect($project['tech_stack'] ?? [])->filter()->values()->all();
        $items   = collect($project['features'] ?? [])->filter()->values()->all();

        // هل العناصر هي رموز سمات مثل ANL/EXP/CRE...؟
        $isTraitCode = !empty($items) && collect($items)->every(fn($x) => is_string($x) && preg_match('/^[A-Z]{3}$/', $x));

        // ترجمة رموز السمات (للعرض الأجمل)
        $traitMap = [
            'ANL' => 'تحليلي', 'IMP' => 'منفِّذ', 'EXP' => 'استكشافي',
            'CRE' => 'إبداعي',  'ORG' => 'منظَّم', 'COL' => 'تعاوني',
            'ARC' => 'معماري',
        ];
    @endphp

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
                    <div> {{ $project['difficulty'] }} <span class="text-muted">من 5</span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="fw-bold mb-2">🧰 التقنيات المقترحة</div>
                    @if(!empty($tech))
                        <ul class="mb-0">
                            @foreach($tech as $t) <li>{{ $t }}</li> @endforeach
                        </ul>
                    @else
                        <div class="text-muted">لم تُحدَّد تقنيات بعد.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- يفرّق تلقائيًا بين السمات والميزات --}}
        <div class="mt-4">
            @if($isTraitCode)
                <h5>🧬 السمات المطابقة</h5>
                <ul>
                    @foreach($items as $c)
                        <li>{{ $traitMap[$c] ?? $c }}</li>
                    @endforeach
                </ul>
            
            @else
                <h5>✨ الميزات المقترحة</h5>
                @if(!empty($items))
                    <ul>
                        @foreach($items as $f) <li>{{ $f }}</li> @endforeach
                    </ul>
                @else
                    <div class="text-muted">لم يتم توليد ميزات لهذا المشروع.</div>
                @endif
            @endif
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

                {{-- نرسل الميزات فقط إذا لم تكن رموز سمات --}}
                @if(!$isTraitCode)
                    @foreach(($project['features'] ?? []) as $feat)
                        <input type="hidden" name="features[]" value="{{ $feat }}">
                    @endforeach
                @endif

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
            <small class="text-muted">المصدر: {{ $project['_source'] ?? '—' }}</small>
        </div>
    </div>
</div>
@endsection
