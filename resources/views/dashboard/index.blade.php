@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')

    <!-- الترحيب -->
    <div class="card shadow p-4 bg-white mb-4 text-center">
        <h2 class="mb-0">👋 أهلاً 👋 أهلاً {{ $student->name }}</h2>
        <p class="text-muted">مرحباً بك في نظام MatchMyCode</p>
    </div>

    <!-- إحصائيات -->
    <div class="row text-center mb-4">
        <div class="col-md-4 mb-3">
            <div class="card bg-primary text-white shadow-sm">
                <div class="card-body">
                    <i class="bi bi-check-circle fs-2"></i>
                    <h4 class="mt-2">{{ $testsCount ?? 0 }}</h4>
                    <p class="mb-0">الاختبارات التي أجريتها</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-success text-white shadow-sm">
                <div class="card-body">
                    <i class="bi bi-lightbulb fs-2"></i>
                    <h4 class="mt-2">{{ $projectsCount ?? 0 }}</h4>
                    <p class="mb-0">المشاريع المقترحة</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-warning text-white shadow-sm">
                <div class="card-body">
                    <i class="bi bi-star fs-2"></i>
                    <h4 class="mt-2">{{ $savedCount ?? 0 }}</h4>
                    <p class="mb-0">المشاريع المحفوظة</p>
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
        <a href="{{ route('projects.random') }}" class="btn btn-outline-secondary">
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


     <!-- Project Modal -->
    <div class="modal fade" id="projectModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="projectTitle"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p id="projectDescription"></p>
            <p><strong>المدة:</strong> <span id="projectDuration"></span> يوم</p>
            <ul id="projectFeatures"></ul>
          </div>
          <div class="modal-footer">
            <form id="saveProjectForm" method="POST" action="{{ route('saved-projects.store') }}">
              @csrf
              <input type="hidden" name="project_id" id="modalProjectId">
              <button type="submit" class="btn btn-success">💾 حفظ المشروع</button>
            </form>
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

     // === المودال ===
   document.addEventListener("DOMContentLoaded", function () {
        const buttons = document.querySelectorAll(".view-project");

        buttons.forEach(btn => {
            btn.addEventListener("click", function () {
                const id = this.dataset.id;
                const title = this.dataset.title;
                const description = this.dataset.description;
                const duration = this.dataset.duration;
                const features = JSON.parse(this.dataset.features);

                document.getElementById("projectTitle").innerText = title;
                document.getElementById("projectDescription").innerText = description;
                document.getElementById("projectDuration").innerText = duration;

                const featuresList = document.getElementById("projectFeatures");
                featuresList.innerHTML = "";
                features.forEach(f => {
                    featuresList.innerHTML += `<li>${f}</li>`;
                });

                document.getElementById("modalProjectId").value = id;

                new bootstrap.Modal(document.getElementById("projectModal")).show();
            });
        });
    });
</script>
@endsection
