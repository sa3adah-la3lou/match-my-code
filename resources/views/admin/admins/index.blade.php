@extends('layouts.admin')

@section('title', 'إدارة الأدمنز')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>👥 إدارة الأدمنز</h2>
        <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">➕ إضافة أدمن</a>
    </div>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif
    @if($errors->has('err'))
        <div class="alert alert-danger">{{ $errors->first('err') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.admins.index') }}" class="card card-body shadow-sm mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">بحث (اسم/إيميل)</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="ابحث عن أدمن...">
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
                    <th>الاسم</th>
                    <th>البريد</th>
                    <th>تاريخ الإضافة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admins as $idx => $a)
                    <tr>
                        <td>{{ $admins->firstItem() + $idx }}</td>
                        <td class="text-start">{{ $a->name }}</td>
                        <td class="text-start">{{ $a->email }}</td>
                        <td>{{ $a->created_at?->format('Y-m-d H:i') }}</td>
                        <td>
                            <form action="{{ route('admin.admins.destroy', $a) }}" method="POST"
                                  onsubmit="return confirm('متأكد من حذف هذا الأدمن؟')"
                                  class="d-inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger"
                                    {{ $a->id == ($currentAdminId ?? 0) ? 'disabled title=لا_يمكن_حذف_نفسك' : '' }}>
                                    حذف
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">لا يوجد أدمنز.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-center">
        {{ $admins->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
@endsection
