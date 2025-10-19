@extends('layouts.admin')

@section('title', 'إدارة الطلاب')

@section('content')
    <h2 >👨‍🎓 قائمة الطلاب</h2>
    <p class="text-muted">هنا يمكنك استعراض معلومات الطلاب ومتابعة تفاصيلهم.</p>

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
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                    @php
                        // جلب أعلى نتيجة شخصية للطالب
                        $topScore = $student->scores->sortByDesc('percentage')->first();
                    @endphp

                    <tr>
                        <td>{{ $student->id }}</td>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->email }}</td>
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
                                            // ترتيب المجموعات حسب أحدث تاريخ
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
                                                            <strong>{{ $score->trait_code }}</strong>: 
                                                            {{ $score->percentage }}%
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
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
