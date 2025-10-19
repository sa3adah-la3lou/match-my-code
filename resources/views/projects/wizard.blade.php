@extends('layouts.app')

@section('title','🎛️ إعداد مشروعك')

@section('content')
<div class="col-md-10 offset-md-1">

  <div class="card shadow p-4 mb-4">
    <h4 class="mb-2">🔎 ملخّص شخصيتك (اختصار)</h4>
    @php
      $order = config('personality.traits', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);
      $labels = ['ANL'=>'Analyst','IMP'=>'Implementer','EXP'=>'Explorer','CRE'=>'Creative','ORG'=>'Organizer','COL'=>'Collaborator','ARC'=>'Architect'];
    @endphp
    <div class="row">
      @foreach($order as $t)
        <div class="col-md-3 col-6 mb-2">
          <div class="border rounded p-2 text-center">
            <div class="small text-muted">{{ $labels[$t] }} ({{ $t }})</div>
            <div class="fw-bold">{{ number_format($distribution[$t] ?? 0, 2) }}%</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <form action="{{ route('projects.wizard.store') }}" method="POST" class="card shadow p-4">
    @csrf
    <input type="hidden" name="test_id" value="{{ $testId }}">
    <input type="hidden" name="student_id" value="{{ $studentId }}">

    <h4 class="mb-3">🧭 أسئلة موجّهة لبناء فكرة المشروع</h4>

    <div class="mb-3">
      <label class="form-label">مجالات الاهتمام</label>
      @php
        $domains = ['Web','Mobile','AI','Data Science','Security','DevOps','IoT','Game'];
        $quick = ($mode ?? null) === 'quick';
      @endphp
      <div class="row">
        @foreach($domains as $d)
          <div class="col-md-3 col-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="domain_interests[]" value="{{ $d }}"
                     {{ $quick && in_array($d,['Web','AI']) ? 'checked' : '' }}>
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
               placeholder="طلاب جامعة، أصحاب متاجر صغيرة..." value="{{ $quick ? 'طلاب جامعة' : '' }}">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">الإطار الزمني</label>
        <select class="form-select" name="time_frame" required>
          <option value="1-2w">1–2 أسابيع</option>
          <option value="3-4w" selected>3–4 أسابيع</option>
          <option value="5-8w">5–8 أسابيع</option>
          <option value=">8w">أكثر من 8 أسابيع</option>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">المشكلة التي تريد حلّها (اختياري)</label>
      <textarea class="form-control" name="problem" rows="2" placeholder="مثلاً: إدارة الوقت والدراسة بذكاء">{{ $quick ? 'تنظيم الدراسة وتحديد الأولويات' : '' }}</textarea>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">مستوى الصعوبة</label>
        <div class="d-flex gap-3">
          @foreach(['beginner'=>'مبتدئ','intermediate'=>'متوسط','advanced'=>'متقدم'] as $v=>$txt)
            <div class="form-check">
              <input class="form-check-input" type="radio" name="difficulty" value="{{ $v }}" {{ $v==='intermediate'?'checked':'' }}>
              <label class="form-check-label">{{ $txt }}</label>
            </div>
          @endforeach
        </div>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">المنصّات المستهدفة</label>
        <div class="d-flex gap-3 flex-wrap">
          @foreach(['web'=>'Web','mobile'=>'Mobile','desktop'=>'Desktop'] as $val=>$txt)
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="platforms[]" value="{{ $val }}"
                     {{ $quick && $val==='web' ? 'checked' : '' }}>
              <label class="form-check-label">{{ $txt }}</label>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">تقنيات مفضلة (اختياري)</label>
      <div class="row">
        @foreach([
    // Backend Frameworks
    'Laravel', 'Node.js (Express)', 'Django', 'FastAPI', 'Spring Boot', 'ASP.NET Core',

    // Frontend Frameworks
    'React', 'Vue', 'Next.js', 'Nuxt', 'Angular', 'Svelte',

    // Databases
    'MySQL', 'PostgreSQL', 'MongoDB', 'SQLite', 'Redis (Caching)', 'Firebase',

    // Mobile Development
    'Flutter', 'React Native', 'Swift (iOS)', 'Kotlin (Android)',

    // DevOps & Tools
    'Docker', 'Kubernetes', 'Git/GitHub', 'CI/CD (GitHub Actions)', 'Nginx', 'Apache',

    // Other Skills
    'GraphQL', 'REST APIs', 'Tailwind CSS', 'Bootstrap', 'Sass', 'TypeScript', 'Electron', '.NET MAUI'
] as $t)

          <div class="col-md-3 col-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="tech_stack[]" value="{{ $t }}"
                     {{ $quick && in_array($t,['Laravel','MySQL','Blade']) ? 'checked' : '' }}>
              <label class="form-check-label">{{ $t }}</label>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">مصادر بيانات مقترحة (اختياري)</label>
        <input class="form-control" name="data_sources" placeholder="CSV/Google Sheets/API عامة" value="">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">قيود/ملاحظات (اختياري)</label>
        <input class="form-control" name="constraints" placeholder="بدون اشتراكات مدفوعة، يعمل أوفلاين..." value="">
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">أهداف التعلّم (اختياري)</label>
        <input class="form-control" name="learning_goals" placeholder="تعلم APIs، تحسين الـUX..." value="">
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">المخرجات المتوقعة (اختياري)</label>
        <input class="form-control" name="deliverables" placeholder="Prototype، عرض تقديمي، تقرير..." value="">
      </div>
    </div>

    <div class="text-center">
      <button type="submit" class="btn btn-success btn-lg px-5">
        🤖 توليد المشروع
      </button>
    </div>
  </form>

</div>
@endsection
