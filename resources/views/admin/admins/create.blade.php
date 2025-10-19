@extends('layouts.admin')

@section('title', 'إضافة أدمن')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>🧑‍💼 إضافة أدمن جديد</h2>
        <a href="{{ route('admin.admins.index') }}" class="btn btn-outline-secondary">رجوع</a>
    </div>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.admins.store') }}" method="POST" class="card card-body shadow-sm">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">الاسم</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">البريد الإلكتروني</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">كلمة المرور</label>
                <input type="password" name="password_hash" class="form-control" minlength="8" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">تأكيد كلمة المرور</label>
                <input type="password" name="password_hash_confirmation" class="form-control" minlength="8" required>
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-success">حفظ الأدمن</button>
        </div>
    </form>
@endsection
