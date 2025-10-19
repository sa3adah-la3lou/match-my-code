@extends('layouts.app')

@section('title', 'تسجيل الدخول')

@section('content')
<div class="col-md-6 offset-md-3">
    <div class="card p-4 bg-white shadow">
        <h3 class="text-center mb-4">🔑 تسجيل الدخول</h3>

        {{-- رسالة نجاح --}}
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        {{-- رسالة خطأ عامة --}}
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label">الإيميل</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                @error('email') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">كلمة السر</label>
                <input type="password" name="password" class="form-control" required minlength="6">
                @error('password') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <button type="submit" class="btn btn-success w-100">دخول</button>
        </form>

        <div class="text-center mt-3">
            <a href="{{ route('students.create') }}">إنشاء حساب جديد</a>
        </div>
    </div>
</div>

{{-- تحقق ديناميكي --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = document.querySelectorAll('input');

    inputs.forEach(input => {
        input.addEventListener('input', function () {
            if (this.checkValidity()) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        });
    });
});
</script>
@endsection
