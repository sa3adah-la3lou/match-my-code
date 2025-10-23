@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')

@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show" role="alert" dir="rtl">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif

    <!-- الترحيب -->
    <div class="card shadow p-4 bg-white mb-4 text-center">
        <h2 class="mb-0">👋 أهلاً 👋 أهلاً {{ $student->name }}</h2>
        <p class="text-muted">مرحباً بك في نظام MatchMyCode</p>
    </div>

    <!-- إحصائيات (قابلة للضغط تفتح مودال) -->
    <div class="row text-center mb-4">
        <div class="col-md-6 mb-3">
            <div class="card bg-primary text-white shadow-sm h-100">
                <div class="card-body position-relative" role="button">
                    <i class="bi bi-check-circle fs-2"></i>
                    <h4 class="mt-2">{{ $testsCount ?? 0 }}</h4>
                    <p class="mb-0">الاختبارات التي أجريتها</p>
                    <a href="#" class="stretched-link"
                       data-bs-toggle="modal" data-bs-target="#testsModal"
                       aria-label="عرض نتائج الاختبارات"></a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card bg-warning text-white shadow-sm h-100">
                <div class="card-body position-relative" role="button">
                    <i class="bi bi-star fs-2"></i>
                    <h4 class="mt-2">{{ $savedCount ?? 0 }}</h4>
                    <p class="mb-0">المشاريع المحفوظة</p>
                    <a href="#" class="stretched-link"
                       data-bs-toggle="modal" data-bs-target="#savedProjectsModal"
                       aria-label="عرض المشاريع المحفوظة"></a>
                </div>
            </div>
        </div>
    </div>

    <!-- كيف يعمل النظام + أزرار سريعة -->
    <div class="card shadow p-4 bg-white mb-4" dir="rtl">
        <h4 class="mb-3">ℹ️ كيف يعمل MatchMyCode؟</h4>

        <ol class="mb-4 text-muted">
            <li class="mb-1">تجري اختبار الشخصية لنفهم تفضيلاتك التقنية ونقاط قوتك.</li>
            <li class="mb-1">تجاوب على أسئلة بسيطة لتحديد مجالك واهتماماتك.</li>
            <li class="mb-1">نقترح لك مشاريع مناسبة تعتمد على نتيجتك وإجاباتك.</li>
        </ol>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('projects.random') }}" class="btn btn-outline-secondary" data-loading="page">
                🎲 توليد مشروع عشوائي
            </a>
            <a href="{{ route('tests.create') }}" class="btn btn-primary">
                🧪 إجراء الاختبار ثم توليد مشروع
            </a>
        </div>
    </div>

    <!-- الرسوم البيانية -->
    <div class="card shadow p-4 bg-white">
        <h4 class="mb-4">📊 نتائج تحليل الشخصية</h4>

        <!-- Tabs Navigation -->
        <ul class="nav nav-tabs mb-3" id="chartTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pie-tab" data-bs-toggle="tab" data-bs-target="#pie" type="button" role="tab">
                    Pie Chart
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="bar-tab" data-bs-toggle="tab" data-bs-target="#bar" type="button" role="tab">
                    Bar Chart
                </button>
            </li>
        </ul>

        <!-- Tabs Content -->
        <div class="tab-content" id="chartTabsContent">
            <!-- Pie Chart -->
            <div class="tab-pane fade show active" id="pie" role="tabpanel">
                <div style="max-width:600px; margin:auto;">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>

            <!-- Bar Chart -->
            <div class="tab-pane fade" id="bar" role="tabpanel">
                <canvas id="barChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- ========== Modal: نتائج الاختبارات ========== -->
    <div class="modal fade" id="testsModal" tabindex="-1" aria-hidden="true" dir="rtl">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">🎭 نتائج اختبارات الشخصية <span class="badge bg-primary ms-2">{{ $testsCount ?? 0 }}</span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
          </div>
          <div class="modal-body">
            @if(($groupedScores ?? collect())->isEmpty())
                <div class="alert alert-info mb-0">لا توجد نتائج اختبارات حتى الآن.</div>
            @else
                @php $i = 1; @endphp
                @foreach($groupedScores as $testId => $scoresGroup)
                    @php
                        $latest = $scoresGroup->sortByDesc('created_at')->first();
                        $date   = optional($latest->created_at)->format('Y-m-d H:i');
                    @endphp
                    <div class="card mb-3 shadow-sm">
                        <div class="card-body">
                            <h6 class="text-primary mb-2">📝 اختبار #{{ $i }} <span class="text-muted">— {{ $date }}</span></h6>
                            <ul class="mb-0">
                                @foreach($scoresGroup->sortByDesc('percentage') as $score)
                                    <li><strong>{{ $score->trait_code }}</strong>: {{ $score->percentage }}%</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @php $i++; @endphp
                @endforeach
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
          </div>
        </div>
      </div>
    </div>

<!-- ========== Modal: المشاريع المحفوظة ========== -->
<div class="modal fade" id="savedProjectsModal" tabindex="-1" aria-hidden="true" dir="rtl">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">⭐ المشاريع المحفوظة <span class="badge bg-warning text-dark ms-2">{{ $savedCount ?? 0 }}</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>
      <div class="modal-body">
        @if(($savedProjects ?? collect())->isEmpty())
            <div class="alert alert-info mb-0">لا توجد مشاريع محفوظة حتى الآن.</div>
        @else
            <div class="row">
                @foreach($savedProjects as $saved)
                    @php $p = $saved->project; @endphp

                    <div class="col-md-4 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column position-relative">
                                <h5 class="card-title mb-1">📦 {{ $p->title ?? 'مشروع غير متوفر' }}</h5>

                                @if(isset($p) && !empty($p->duration ?? $p->duration_days))
                                    <small class="text-muted d-block mb-1">
                                        ⏳ المدة: {{ $p->duration ?? $p->duration_days }} يومًا
                                    </small>
                                @endif

                                @if(isset($p) && !empty($p->difficulty))
                                    <small class="text-muted d-block mb-2">🧭 الصعوبة: {{ $p->difficulty }}</small>
                                @endif

                                @if(isset($p) && !empty($p->description))
                                    <p class="card-text mt-2">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($p->description), 140) }}
                                    </p>
                                @endif

                                @if($p)
                                    <!-- JSON آمن لكل مشروع -->
                                    <script type="application/json" id="pj{{ $p->id }}">
                                        {!! json_encode([
                                            'id'          => $p->id,
                                            'title'       => $p->title,
                                            'description' => $p->description,
                                            'duration'    => $p->duration ?? $p->duration_days,
                                            'features'    => $p->features ?? [],
                                            'difficulty'  => $p->difficulty ?? null,
                                            'rationale'   => $p->rationale ?? null,
                                        ], JSON_UNESCAPED_UNICODE) !!}
                                    </script>

                                    <!-- رابط ممدود يجعل البطاقة قابلة للضغط -->
                                    <a href="#"
                                       class="stretched-link view-project"
                                       data-json="#pj{{ $p->id }}"
                                       aria-label="عرض تفاصيل المشروع"></a>
                                @endif
                            </div>
                            <div class="card-footer bg-transparent">
                                <small class="text-muted">
                                    حُفظت بتاريخ: {{ optional($saved->saved_at)->format('Y-m-d H:i') }}
                                </small>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
      </div>
    </div>
  </div>
</div>

    <!-- مودال تفاصيل مشروع واحد -->
    <div class="modal fade" id="projectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="projectTitle"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <p id="projectDescription"></p>
            <p class="mb-1"><strong>المدة:</strong> <span id="projectDuration"></span> يوم</p>
            <p class="mb-2"><strong>الصعوبة:</strong> <span id="projectDifficulty"></span></p>

            <h6 class="mt-3">سبب الترشيح / Rationale:</h6>
            <div id="projectRationale" class="mb-3"></div>

            <h6>الميزات:</h6>
            <ul id="projectFeatures" class="mb-0"></ul>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
        </div>
        </div>
    </div>
    </div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@php
    $chartScores = $orderedScores ?? [0,0,0,0,0,0,0];
@endphp


<script>
    
       const scores = @json($chartScores);


    const labels = [
        'Analyst (ANL)', 'Implementer (IMP)', 'Explorer (EXP)',
        'Creative (CRE)', 'Organizer (ORG)', 'Collaborator (COL)', 'Architect (ARC)'
    ];

    const colors = [
        '#007bff', '#28a745', '#17a2b8',
        '#ffc107', '#6f42c1', '#fd7e14', '#dc3545'
    ];

    // Pie Chart
    new Chart(document.getElementById('pieChart'), {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                label: 'النسبة %',
                data: scores,
                backgroundColor: colors
            }]
        }
    });

    // Bar Chart
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'نسبة الشخصية %',
                data: scores,
                backgroundColor: colors
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    }
                }
            }
        }
    });

 document.addEventListener("DOMContentLoaded", function () {
    const links = document.querySelectorAll(".view-project");

    links.forEach(link => {
        link.addEventListener("click", function (e) {
            e.preventDefault();

            const ref = this.dataset.json;
            const jsonTag = document.querySelector(ref);
            if (!jsonTag) return;

            let proj = {};
            try { proj = JSON.parse(jsonTag.textContent || "{}"); } catch { proj = {}; }

            // الميزات: دعم Array أو JSON string أو Object
            let features = [];
            if (Array.isArray(proj.features)) {
                features = proj.features;
            } else if (typeof proj.features === 'string') {
                try { features = JSON.parse(proj.features); } catch { features = []; }
            } else if (proj.features && typeof proj.features === 'object') {
                features = Object.values(proj.features);
            }

            // تعبئة العناوين الأساسية
            document.getElementById("projectTitle").innerText = proj.title || '';

            // الوصف كنص عادي (لو بدك HTML موثوق: استخدمي innerHTML)
            const descEl = document.getElementById("projectDescription");
            descEl.innerText = (proj.description || '').toString().replace(/\s+\n/g, '\n');
            // descEl.innerHTML = proj.description || ''; // ← فعّلي هالسطر لو الوصف HTML آمن

            document.getElementById("projectDuration").innerText   = proj.duration ?? '';
            document.getElementById("projectDifficulty").innerText = proj.difficulty ?? '';

            // Rationale: يدعم نص/مصفوفة/كائن
            const rationaleEl = document.getElementById("projectRationale");
            rationaleEl.innerHTML = ""; // reset
            if (Array.isArray(proj.rationale)) {
                const ul = document.createElement('ul');
                proj.rationale.forEach(item => {
                    const li = document.createElement('li');
                    li.innerText = (typeof item === 'string') ? item : JSON.stringify(item);
                    ul.appendChild(li);
                });
                rationaleEl.appendChild(ul);
            } else if (proj.rationale && typeof proj.rationale === 'object') {
                const ul = document.createElement('ul');
                Object.values(proj.rationale).forEach(item => {
                    const li = document.createElement('li');
                    li.innerText = (typeof item === 'string') ? item : JSON.stringify(item);
                    ul.appendChild(li);
                });
                rationaleEl.appendChild(ul);
            } else {
                const txt = (proj.rationale || '').toString().trim();
                rationaleEl.innerText = txt.length ? txt : '—';
            }

            // الميزات
            const featuresList = document.getElementById("projectFeatures");
            featuresList.innerHTML = "";
            features.forEach(f => {
                const li = document.createElement('li');
                li.innerText = (typeof f === 'string') ? f : JSON.stringify(f);
                featuresList.appendChild(li);
            });

            new bootstrap.Modal(document.getElementById("projectModal")).show();
        });
    });
});
</script>
@endsection
