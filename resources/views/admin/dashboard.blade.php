@extends('layouts.admin')

@section('title', 'لوحة تحكم المشرف')

@section('content')
    <h2>👋 أهلاً {{ session('admin_name') }}</h2>
    <p class="text-muted">مرحباً بك في لوحة تحكم النظام</p>

    <div class="row text-center">
        <div class="col-md-4 mb-3">
            <div class="card bg-primary text-white shadow">
                <div class="card-body">
                    <h4>👨‍🎓 {{ $studentsCount }}</h4>
                    <p>عدد الطلاب</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-success text-white shadow">
                <div class="card-body">
                    <h4>📊 {{ $testsCount }}</h4>
                    <p>عدد الاختبارات</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-warning text-white shadow">
                <div class="card-body">
                    <h4>💡 {{ $projectsCount }}</h4>
                    <p>عدد المشاريع</p>
                </div>
            </div>
        </div>
    </div>

    {{-- مرات التوليد آخر 14 يوم --}}
    <div class="card shadow mt-4">
        <div class="card-body" style="height: 360px; direction: rtl; text-align: right;">
            <h5 class="mb-3">📈 مرات توليد المشاريع (آخر {{ count($genDaily['labels']) }} يوم)</h5>
            <canvas id="genDailyChart" style="width:100%; height: 280px;"></canvas>
        </div>
    </div>

    {{-- (اختياري) توزيع آخر 24 ساعة --}}
    <div class="card shadow mt-4">
        <div class="card-body" style="height: 360px; direction: rtl; text-align: right;">
            <h5 class="mb-3">⏱️ آخر 24 ساعة (بالحساب لكل ساعة)</h5>
            <canvas id="genHourlyChart" style="width:100%; height: 280px;"></canvas>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Debug بسيط: تأكدي أن البيانات وصلت
    console.log('genDaily:', @json($genDaily));
    console.log('genHourly:', @json($genHourly));

    // رسم اليومي
    (function() {
        const el = document.getElementById('genDailyChart');
        if (!el) return; // حماية من غياب العنصر
        const labels = @json($genDaily['labels'] ?? []);
        const data   = @json($genDaily['counts'] ?? []);
        if (!labels.length) return; // لا ترسمي بدون بيانات

        const ctx = el.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: { labels, datasets: [{ label: 'مرات التوليد / يوم', data, borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, callback: v => Number.isInteger(v) ? v : null } }
                }
            }
        });
    })();

    // رسم آخر 24 ساعة
    (function() {
        const el = document.getElementById('genHourlyChart');
        if (!el) return;
        const labels = @json($genHourly['labels'] ?? []);
        const data   = @json($genHourly['counts'] ?? []);
        if (!labels.length) return;

        const ctx = el.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: { labels, datasets: [{ label: 'مرات التوليد / ساعة', data, borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, callback: v => Number.isInteger(v) ? v : null } }
                }
            }
        });
    })();
});
</script>
@endpush

