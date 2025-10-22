@extends('layouts.app')
@section('title','🎛️ إعداد مشروعك')

@section('content')
<div class="col-md-10 offset-md-1">

  <div class="card shadow p-4 mb-4">
    <h4 class="mb-2">🔎 ملخّص شخصيتك (اختصار)</h4>
    @php
      $order  = config('personality.traits', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);
      $labels = ['ANL'=>'Analyst','IMP'=>'Implementer','EXP'=>'Explorer','CRE'=>'Creative','ORG'=>'Organizer','COL'=>'Collaborator','ARC'=>'Architect'];

      // إعادة تعبئة القيم:
      $inputs = $inputs ?? [];
      $val = fn($key,$default='') => old($key, $inputs[$key] ?? $default);
      $arr = fn($key) => old($key, $inputs[$key] ?? []);
    @endphp
    <div class="row">
      @foreach($order as $t)
        <div class="col-md-3 col-6 mb-2">
          <div class="border rounded p-2 text-center">
            <div class="small text-muted">{{ $labels[$t] }} ({{ $t }})</div>
            <div class="fw-bold">{{ number_format(($distribution[$t] ?? 0), 2) }}%</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <form action="{{ route('projects.wizard.store') }}" method="POST" class="card shadow p-4" data-loading="overlay">
    @csrf
    <input type="hidden" name="test_id" value="{{ old('test_id', $inputs['test_id'] ?? $testId) }}">
    <input type="hidden" name="student_id" value="{{ old('student_id', $inputs['student_id'] ?? $studentId) }}">

    <h4 class="mb-3">🧭 أسئلة موجّهة لبناء فكرة المشروع</h4>

    <div class="mb-3">
      <label class="form-label">مجالات الاهتمام</label>
      @php $domains = ['Web','Mobile','AI','Data Science','Security','DevOps','IoT','Game']; @endphp
      <div class="row">
        @foreach($domains as $d)
          @php $checked = in_array($d, $arr('domain_interests')); @endphp
          <div class="col-md-3 col-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="domain_interests[]" value="{{ $d }}" {{ $checked ? 'checked' : '' }}>
              <label class="form-check-label">{{ $d }}</label>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">المستخدم المستهدف</label>
        <input type="text" class="form-control" name="target_user"
               placeholder="طلاب جامعة، أصحاب متاجر صغيرة..." value="{{ $val('target_user','') }}">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">الإطار الزمني</label>
        @php $tf = $val('time_frame','3-4w'); @endphp
        <select class="form-select" name="time_frame" required>
          <option value="1-2w" {{ $tf==='1-2w'?'selected':'' }}>1–2 أسابيع</option>
          <option value="3-4w" {{ $tf==='3-4w'?'selected':'' }}>3–4 أسابيع</option>
          <option value="5-8w" {{ $tf==='5-8w'?'selected':'' }}>5–8 أسابيع</option>
          <option value=">8w"  {{ $tf==='>8w'?'selected':'' }}>أكثر من 8 أسابيع</option>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">المشكلة التي تريد حلّها (اختياري)</label>
      <textarea class="form-control" name="problem" rows="2" placeholder="مثلاً: إدارة الوقت والدراسة بذكاء">{{ $val('problem','') }}</textarea>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">مستوى الصعوبة</label>
        @php $diff = $val('difficulty','intermediate'); @endphp
        <div class="d-flex gap-3">
          @foreach(['beginner'=>'مبتدئ','intermediate'=>'متوسط','advanced'=>'متقدم'] as $v=>$txt)
            <div class="form-check">
              <input class="form-check-input" type="radio" name="difficulty" value="{{ $v }}" {{ $diff===$v?'checked':'' }}>
              <label class="form-check-label">{{ $txt }}</label>
            </div>
          @endforeach
        </div>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">المنصّات المستهدفة</label>
        <div class="d-flex gap-3 flex-wrap">
          @php $plats = $arr('platforms'); @endphp
          @foreach(['web'=>'Web','mobile'=>'Mobile','desktop'=>'Desktop'] as $valP=>$txt)
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="platforms[]" value="{{ $valP }}"
                     {{ in_array($valP, $plats) ? 'checked' : '' }}>
              <label class="form-check-label">{{ $txt }}</label>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">تقنيات مفضلة (اختياري)</label>
      @php
        $allTech = [
          'Laravel','Node.js (Express)','Django','FastAPI','Spring Boot','ASP.NET Core',
          'React','Vue','Next.js','Nuxt','Angular','Svelte',
          'MySQL','PostgreSQL','MongoDB','SQLite','Redis (Caching)','Firebase',
          'Flutter','React Native','Swift (iOS)','Kotlin (Android)',
          'Docker','Kubernetes','Git/GitHub','CI/CD (GitHub Actions)','Nginx','Apache',
          'GraphQL','REST APIs','Tailwind CSS','Bootstrap','Sass','TypeScript','Electron','.NET MAUI'
        ];
        $picked = $arr('tech_stack');
      @endphp
      <div class="row">
        @foreach($allTech as $t)
          <div class="col-md-3 col-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="tech_stack[]" value="{{ $t }}"
                     {{ in_array($t, $picked) ? 'checked' : '' }}>
              <label class="form-check-label">{{ $t }}</label>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">مصادر بيانات مقترحة (اختياري)</label>
        <input class="form-control" name="data_sources" placeholder="CSV/Google Sheets/API عامة" value="{{ $val('data_sources','') }}">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">قيود/ملاحظات (اختياري)</label>
        <input class="form-control" name="constraints" placeholder="بدون اشتراكات مدفوعة، يعمل أوفلاين..." value="{{ $val('constraints','') }}">
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">أهداف التعلّم (اختياري)</label>
        <input class="form-control" name="learning_goals" placeholder="تعلم APIs، تحسين الـUX..." value="{{ $val('learning_goals','') }}">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">المخرجات المتوقعة (اختياري)</label>
        <input class="form-control" name="deliverables" placeholder="Prototype، عرض تقديمي، تقرير..." value="{{ $val('deliverables','') }}">
      </div>
    </div>

    <div class="text-center">
      <button type="submit" class="btn btn-success d-inline-flex align-items-center" data-loading="btn">
        <span class="spinner-border spinner-border-sm me-2 d-none" data-spinner role="status"></span>
        🚀 توليد المشروع
      </button>
    </div>
  </form>

</div>
@endsection
