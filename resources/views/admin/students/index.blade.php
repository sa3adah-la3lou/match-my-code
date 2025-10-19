@extends('layouts.admin')

@section('title', 'إدارة الطلاب')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2>👨‍🎓 قائمة الطلاب</h2>
            <p class="text-muted mb-0">هنا يمكنك استعراض معلومات الطلاب ومتابعة تفاصيلهم.</p>
        </div>
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary">➕ إنشاء طالب</a>
    </div>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.students.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">بحث (اسم/إيميل)</label>
                <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control" placeholder="ابحث عن طالب...">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100">بحث</button>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الاسم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الشخصية التقنية</th>
                    <th>عدد الاختبارات</th>
                    <th>عدد المشاريع</th>
                    <th>تفاصيل</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                    @php
                        $topScore = $student->scores->sortByDesc('percentage')->first();
                    @endphp
                    <tr>
                        <td>{{ $student->id }}</td>
                        <td class="text-start">{{ $student->name }}</td>
                        <td class="text-start">{{ $student->email }}</td>
                        <td>
                            @if($topScore)
                                {{ $topScore->trait_code }} ({{ $topScore->percentage }}%)
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $student->personality_tests_count }}</td>
                        <td>{{ $student->savedProjects->count() }}</td>
                        <td>
                            <button class="btn btn-sm btn-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#studentModal{{ $student->id }}">
                                👁 عرض
                            </button>
                        </td>
                        <td>
                            <form action="{{ route('admin.students.destroy', $student) }}" method="POST"
                                  onsubmit="return confirm('متأكد من حذف هذا الطالب وجميع بياناته المرتبطة؟')"
                                  class="d-inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </td>
                    </tr>

                    <!-- Modal تفاصيل الطالب -->
                    <div class="modal fade" id="studentModal{{ $student->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header bg-dark text-white">
                                    <h5 class="modal-title">📌 تفاصيل الطالب: {{ $student->name }}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p><strong>📧 البريد:</strong> {{ $student->email }}</p>
                                    <p><strong>📊 عدد المشاريع:</strong> {{ $student->savedProjects->count() }}</p>

                                    <hr>
                                    <h6>🎭 نتائج اختبارات الشخصية:</h6>
                                    @if($student->scores->count() > 0)
                                        @php
                                            $groupedScores = $student->scores
                                                ->sortByDesc('created_at')
                                                ->groupBy('test_id');
                                        @endphp
                                        @foreach($groupedScores as $testId => $scoresGroup)
                                            <div class="mb-3">
                                                <h6 class="text-primary">📝 اختبار #{{ $loop->iteration }}</h6>
                                                <ul>
                                                    @foreach($scoresGroup->sortByDesc('percentage') as $score)
                                                        <li>
                                                            <strong>{{ $score->trait_code }}</strong>: {{ $score->percentage }}%
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endforeach
                                    @else
                                        <p>ما في نتائج شخصية مسجلة.</p>
                                    @endif
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="8">لا يوجد طلاب.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-center">
        {{ $students->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
@endsection
