@extends('layouts.admin')

@section('title', 'إدارة أسئلة الاختبار')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>❓ إدارة أسئلة الاختبار</h2>
        <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">➕ إضافة سؤال</a>
    </div>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.questions.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">   
            <div class="col-md-6">
                <label class="form-label">بحث في متن السؤال</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="اكتب جزءًا من نص السؤال...">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100">بحث</button>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>النص</th>
                    <th>ترتيب العرض</th>
                    <th>عدد الخيارات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($questions as $idx => $question)
                    <tr>
                        <td>{{ $questions->firstItem() + $idx }}</td>
                        <td class="text-start">{{ Str::limit($question->text, 120) }}</td>
                        <td>{{ $question->order_index }}</td>
                        <td>{{ $question->options_count }}</td>
                        <td>
                            <a class="btn btn-sm btn-secondary" href="{{ route('admin.questions.edit', $question) }}">تعديل</a>
                            <form action="{{ route('admin.questions.destroy', $question) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('متأكد من الحذف؟ سيُحذف السؤال وكل خياراته.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">لا توجد أسئلة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $questions->withQueryString()->links() }}
@endsection
