@extends('layouts.app')
@section('title','🎯 مشروعك المقترح')

@section('content')
<div class="col-md-10 offset-md-1" dir="rtl">
  <div class="card shadow p-4">
    <h3 class="mb-1">{{ $project['title'] }}</h3>
    <div class="text-muted mb-3">المدّة: {{ $project['duration'] ?? 'غير محددة' }}</div>
    <p class="mb-3">{{ $project['description'] }}</p>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>⚙️ التقنيات المقترحة</h5>
          <ul class="mb-0">
            @foreach(($project['tech_stack'] ?? []) as $t) <li>{{ $t }}</li> @endforeach
          </ul>
        </div>
      </div>
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>🖥️ المنصات</h5>
          <ul class="mb-0">
            @foreach(($project['platforms'] ?? []) as $p) <li>{{ $p }}</li> @endforeach
          </ul>
        </div>
      </div>
    </div>

    <div class="border rounded p-3 mt-3">
      <h5>🧩 الميزات الأساسية</h5>
      <ul class="mb-0">
        @foreach(($project['features'] ?? []) as $f) <li>{{ $f }}</li> @endforeach
      </ul>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>🗺️ المراحل/المعالم</h5>
          <ol class="mb-0">
            @foreach(($project['milestones'] ?? []) as $m) <li>{{ $m }}</li> @endforeach
          </ol>
        </div>
      </div>
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>⚠️ المخاطر</h5>
          <ul class="mb-0">
            @foreach(($project['risks'] ?? []) as $r) <li>{{ $r }}</li> @endforeach
          </ul>
        </div>
      </div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>📊 مقاييس التقييم</h5>
          <ul class="mb-0">
            @foreach(($project['metrics'] ?? []) as $m) <li>{{ $m }}</li> @endforeach
          </ul>
        </div>
      </div>
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h5>🗂️ بيانات/مصادر</h5>
          <ul class="mb-0">
            @foreach(($project['datasets'] ?? []) as $d) <li>{{ $d }}</li> @endforeach
          </ul>
        </div>
      </div>
    </div>

    @if(!empty($project['extensions']))
    <div class="border rounded p-3 mt-3">
      <h5>🚀 أفكار تطوير لاحقاً</h5>
      <ul class="mb-0">
        @foreach($project['extensions'] as $e) <li>{{ $e }}</li> @endforeach
      </ul>
    </div>
    @endif

    @if(!empty($project['notes']))
    <div class="border rounded p-3 mt-3">
      <h5>📝 ملاحظات</h5>
      <ul class="mb-0">
        @foreach($project['notes'] as $n) <li>{{ $n }}</li> @endforeach
      </ul>
    </div>
    @endif

    <div class="text-center mt-4">
      <a href="{{ route('projects.wizard', ['test_id'=>request('test_id'),'student_id'=>request('student_id')]) }}" class="btn btn-outline-primary">
        🔄 تعديل المدخلات
      </a>
      <button class="btn btn-secondary" onclick="window.print()">🖨️ طباعة</button>
    </div>
  </div>
</div>
@endsection
