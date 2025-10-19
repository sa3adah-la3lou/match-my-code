@extends('layouts.auth-admin')

@section('title', 'تسجيل دخول المشرف')

@section('content')
<div class="row justify-content-center" dir="rtl">
    <div class="col-md-5">
        <div class="card shadow p-4 text-end">
            <h3 class="text-center mb-4">🔑 تسجيل دخول المشرف</h3>

            <!-- رسائل الخطأ -->
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary w-100">دخول</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
