@extends('layouts.app')

@section('title','نتائج تحليل الشخصية')

@section('content')
<div class="col-md-10 offset-md-1">

    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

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

    <!-- (اختياري) جدول القيم -->
    <div class="card shadow p-4 bg-white mt-4">
        <h5 class="mb-3">القيم التفصيلية</h5>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr><th>#</th><th>Trait</th><th>Percentage</th></tr>
                </thead>
                <tbody>
                    @php
                        $order = ['ANL','IMP','EXP','CRE','ORG','COL','ARC'];
                        $labels = [
                            'ANL' => 'Analyst (ANL)',
                            'IMP' => 'Implementer (IMP)',
                            'EXP' => 'Explorer (EXP)',
                            'CRE' => 'Creative (CRE)',
                            'ORG' => 'Organizer (ORG)',
                            'COL' => 'Collaborator (COL)',
                            'ARC' => 'Architect (ARC)',
                        ];
                        $byCode = $scores->keyBy('trait_code');
                    @endphp
                    @foreach($order as $i => $code)
                        <tr>
                            <td>{{ $i+1 }}</td>
                            <td>{{ $labels[$code] }}</td>
                            <td>{{ number_format((float)($byCode[$code]->percentage ?? 0), 2) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2 justify-content-center my-3">
    <a href="{{ route('projects.wizard', ['test_id' => request('test_id'), 'student_id' => request('student_id')]) }}"
       class="btn btn-primary px-4">
        ✍️ ابدأ أسئلة المشروع
    </a>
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
        data: { labels, datasets: [{ label: 'النسبة %', data: scores, backgroundColor: colors }] },
        options: { responsive: true }
    });

    // Bar Chart
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'نسبة الشخصية %', data: scores, backgroundColor: colors }] },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100,
                    ticks: { callback: (v)=> v + '%' }
                }
            }
        }
    });

    // (اختياري) كود المودال للمشاريع كما هو عندك
</script>
@endsection