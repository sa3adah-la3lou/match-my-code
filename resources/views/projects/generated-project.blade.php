@extends('layouts.app')
@section('title','🎯 مشروعك المقترح')

@section('content')
<div class="col-md-10 offset-md-1" dir="rtl">
  <div class="card shadow p-4">
    <h3 class="mb-1">{{ $project['title'] }}</h3>
    <div class="text-muted mb-3">المدّة: {{ $project['duration'] ?? ($project['duration_days'] ?? 'غير محددة') }}</div>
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

<div class="text-center mt-4 d-flex flex-wrap gap-2 justify-content-center">

{{-- 🔹 حفظ المشروع --}}
<form id="saveForm" action="{{ route('projects.save') }}" method="POST" data-loading="overlay">
  @csrf
  <input type="hidden" name="title"         value="{{ $project['title'] }}">
  <input type="hidden" name="description"   value="{{ $project['description'] }}">
  <input type="hidden" name="duration_days"
       value="{{ is_numeric($project['duration_days'] ?? null) ? (int) $project['duration_days'] : '' }}">
  <input type="hidden" name="rationale"     value="{{ $project['rationale'] ?? '' }}">
  @foreach(($project['features'] ?? []) as $feat)
    <input type="hidden" name="features[]" value="{{ $feat }}">
  @endforeach
  @if(!empty($project['req_id']))
    <input type="hidden" name="req_id" value="{{ $project['req_id'] }}">
  @endif

  {{-- ✅ مهم لعدم الوقوع في back() نحو POST --}}
  <input type="hidden" name="test_id" value="{{ $inputs['test_id'] ?? request('test_id') }}">
  <input type="hidden" name="student_id" value="{{ $inputs['student_id'] ?? request('student_id') }}">

  <button type="submit" class="btn btn-success d-inline-flex align-items-center" data-loading="btn">
    <span class="spinner-border spinner-border-sm me-2 d-none" data-spinner></span>
    💾 حفظ المشروع
  </button>
</form>


  {{-- 🔁 إعادة التوليد بنفس المدخلات --}}
  <form id="regenForm" action="{{ route('projects.wizard.regenerate') }}" method="POST" data-loading="overlay">
    @csrf
    @foreach(($inputs ?? []) as $key=>$val)
      @if(is_array($val))
        @foreach($val as $one)
          <input type="hidden" name="{{ $key }}[]" value="{{ $one }}">
        @endforeach
      @else
        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
      @endif
    @endforeach

    <button type="submit" class="btn btn-secondary d-inline-flex align-items-center" data-loading="btn">
      <span class="spinner-border spinner-border-sm me-2 d-none" data-spinner></span>
      🔁 إعادة التوليد
    </button>
  </form>

  {{-- ✏️ تعديل المدخلات مع إعادة ملء الحقول --}}
  @php $q = http_build_query($inputs ?? []); @endphp
  <a href="{{ route('projects.wizard') . ($q ? ('?'.$q) : '') }}"
     class="btn btn-outline-primary" data-loading="page">
    ✏️ تعديل المدخلات
  </a>
</div>

{{-- ===== JS: حماية من ضرب فورمين معاً + سبنر لطيف ===== --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const forms = document.querySelectorAll('form[data-loading="overlay"]');

  // حماية من الإرسال المكرر وتعطيل باقي الأزرار
  forms.forEach((form) => {
    form.addEventListener('submit', function (e) {
      if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.submitting = '1';

      // فعّل السبنر على زر هذا الفورم فقط
      const btn = form.querySelector('button[type="submit"][data-loading="btn"]');
      if (btn) {
        const sp = btn.querySelector('[data-spinner]');
        if (sp) sp.classList.remove('d-none');
        btn.disabled = true;
      }

      // عطّل أزرار إرسال باقي الفورمات حتى لا تُرسل بالغلط
      forms.forEach((f) => {
        if (f !== form) {
          f.querySelectorAll('button[type="submit"]').forEach((b) => b.disabled = true);
        }
      });
    }, { capture: true });
  });

  // تأكيد أن نقر زر داخل فورم ما يسرّب الحدث لشيء عام قد يعمل submit لفورم آخر
  document.querySelectorAll('button[data-loading="btn"]').forEach((btn) => {
    btn.addEventListener('click', function (ev) {
      ev.stopPropagation();
      const form = btn.closest('form');
      if (!form) return;
      if (form.dataset.submitting === '1') {
        ev.preventDefault();
      }
      // ملاحظة: لا نستدعي form.submit() يدويًا لنتجنب الإرسال المزدوج؛ نتركه للسلوك الافتراضي.
    });
  });
});
</script>
@endpush

  </div>
</div>
@endsection
