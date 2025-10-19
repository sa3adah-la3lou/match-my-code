@extends('layouts.app')
@section('title', 'تسجيل طالب')

@section('content')
<div class="col-md-6 offset-md-3">
    <div class="card p-4 bg-white shadow">
        <h3 class="text-center mb-4">✨ تسجيل حساب طالب جديد</h3>

        <form action="{{ route('register.submit') }}" method="POST" class="needs-validation" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label">الاسم</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                <div class="valid-feedback">✔️ جيد!</div>
                <div class="invalid-feedback">الاسم مطلوب</div>
                @error('name') <small class="text-danger d-block">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">الإيميل</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                <div class="valid-feedback">✔️ صالح!</div>
                <div class="invalid-feedback">الرجاء إدخال إيميل صحيح</div>
                @error('email') <small class="text-danger d-block">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">كلمة السر</label>
                <input type="password" name="password" class="form-control" required minlength="6">
                <div class="valid-feedback">✔️ جيد!</div>
                <div class="invalid-feedback">كلمة السر مطلوبة (6 أحرف على الأقل)</div>
                @error('password') <small class="text-danger d-block">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label">تأكيد كلمة السر</label>
                <input type="password" name="password_confirmation" class="form-control" required>
                <div class="valid-feedback">✔️ متطابق!</div>
                <div class="invalid-feedback">الرجاء تأكيد كلمة السر</div>
            </div>

            <button type="submit" class="btn btn-primary w-100">تسجيل 🚀</button>
        </form>
    </div>
</div>

{{-- JS للتحقق الفوري --}}
<script>
(() => {
  'use strict';
  const form = document.querySelector('.needs-validation');

  // تفعيل Bootstrap validation عند الإرسال
  form.addEventListener('submit', (event) => {
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
    }
    form.classList.add('was-validated');
  }, false);

  // فحص فوري لكل حقل
  ['name','email','password','password_confirmation'].forEach((n) => {
    const el = form.querySelector(`[name="${n}"]`);
    el.addEventListener('input', () => {
      if (n === 'password_confirmation') {
        const p1 = form.querySelector('[name="password"]').value;
        const p2 = el.value;
        if (p2 && p2 === p1) {
          el.setCustomValidity('');
          el.classList.add('is-valid'); el.classList.remove('is-invalid');
        } else {
          el.setCustomValidity('Mismatch');
          el.classList.add('is-invalid'); el.classList.remove('is-valid');
        }
      } else {
        if (el.checkValidity()) {
          el.classList.add('is-valid'); el.classList.remove('is-invalid');
        } else {
          el.classList.add('is-invalid'); el.classList.remove('is-valid');
        }
      }
    });
  });
})();
</script>
@endsection
