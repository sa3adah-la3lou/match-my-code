<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>MatchMyCode — الصفحة الرئيسية</title>
  <!-- Tailwind CDN for quick drop-in. For production, integrate Tailwind via Vite. -->
  <script src="https://cdn.tailwindcss.com"></script>
  <meta name="theme-color" content="#7c3aed" />
  <style>
    /* Smooth entry */
    .fade-in { animation: fadeIn 0.9s ease-out both; }
    @keyframes fadeIn { from {opacity:0; transform: translateY(6px)} to {opacity:1; transform: translateY(0)} }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-violet-700 via-indigo-700 to-fuchsia-600 text-white selection:bg-white/30">
  <!-- Decorative shapes -->
  <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
    <div class="absolute -top-24 -left-24 w-[38rem] h-[38rem] rounded-full bg-white/10 blur-3xl"></div>
    <div class="absolute -bottom-16 -right-16 w-[30rem] h-[30rem] rounded-full bg-black/10 blur-3xl"></div>
  </div>

  <!-- Nav -->
  <header class="relative z-10">
    <div class="max-w-6xl mx-auto px-5 py-6 flex items-center justify-between">
      <a href="#" class="flex items-center gap-3 group">
        <!-- Simple lightning/dragon-ish emblem -->
        <span class="inline-grid place-items-center w-10 h-10 rounded-2xl bg-white/15 border border-white/20 shadow-lg">
          <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6">
            <path d="M13 2L3 14h6l-2 8 10-12h-6l2-8z" class="opacity-90"/>
          </svg>
        </span>
        <span class="text-xl font-semibold tracking-wide">MatchMyCode</span>
      </a>
      <nav class="hidden sm:flex items-center gap-4 text-sm">
        <a href="#about" class="px-3 py-2 rounded-xl hover:bg-white/10">عن المنصة</a>
        <a href="{{ route('students.create') }}" class="px-3 py-2 rounded-xl hover:bg-white/10">ابدأ الآن</a>
      </nav>
    </div>
  </header>

  <!-- Hero -->
  <main class="relative z-10">
    <section class="max-w-6xl mx-auto px-5 pt-8 pb-14 sm:pt-14">
      <div class="grid md:grid-cols-2 items-center gap-10">
        <div class="fade-in">
          <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold leading-[1.2]">
            منصة ذكية تقترح لك مشروع تخرج
            مناسب لمهاراتك وشخصيتك
          </h1>
          <p class="mt-4 text-white/85 leading-8 max-w-prose">
            من تحليل الشخصية إلى اقتراح التقنيات والمدة الزمنية — MatchMyCode يصنع لك مسارًا واضحًا بخطوات عملية.
          </p>

          <div id="auth" class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('login.form') }}" class="px-5 py-3 rounded-2xl bg-white text-violet-800 font-semibold shadow-lg hover:shadow-xl hover:scale-[1.02] transition">
              دخول الطالب
            </a>
            <a href="{{ route('students.create') }}" class="px-5 py-3 rounded-2xl bg-white/15 border border-white/25 font-semibold hover:bg-white/20">
              تسجيل طالب جديد
            </a>
            <a href="{{ url('/admin/login') }}" class="px-5 py-3 rounded-2xl bg-black/25 border border-white/15 font-semibold hover:bg-black/30">
              دخول المشرف
            </a>
          </div>    
        </div>

        <div class="relative fade-in md:delay-100">
          <div class="rounded-3xl border border-white/20 bg-white/10 backdrop-blur p-6 shadow-2xl">
            <div class="grid grid-cols-2 gap-4">
              <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
                <div class="text-sm opacity-90">تحليل الشخصية</div>
                <div class="mt-3 text-2xl font-bold">+10 سمات</div>
              </div>
              <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
                <div class="text-sm opacity-90">مدة التنفيذ</div>
                <div class="mt-3 text-2xl font-bold">30-90 يومًا</div>
              </div>
              <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
                <div class="text-sm opacity-90">تقنيات مقترحة</div>
                <div class="mt-3 text-2xl font-bold">Laravel • React • MySQL</div>
              </div>
              <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
                <div class="text-sm opacity-90">مميزات المشروع</div>
                <div class="mt-3 text-2xl font-bold">4–8 ميزة أساسية</div>
              </div>
            </div>

            <div class="mt-6 rounded-2xl bg-white/10 p-4 border border-white/20">
              <div class="flex items-center gap-3">
                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6">
                  <path d="M12 3l2.39 4.84 5.34.78-3.86 3.76.91 5.32L12 15.9l-4.78 2.8.91-5.32L4.27 8.62l5.34-.78L12 3z" />
                </svg>
                <p class="text-sm leading-6 text-white/90">
                  "اقتراحات دقيقة وسريعة — وفّرت علي أسابيع من التشتت!"
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- About -->
    <section id="about" class="relative z-10">
      <div class="max-w-6xl mx-auto px-5 pb-16">
        <div class="rounded-3xl bg-white/10 border border-white/20 backdrop-blur p-6 md:p-10">
          <h2 class="text-2xl md:text-3xl font-bold">كيف تعمل المنصة؟</h2>
          <div class="mt-6 grid md:grid-cols-3 gap-6">
            <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
              <div class="text-white/80 text-sm">1</div>
              <h3 class="mt-2 font-semibold">حلّل شخصيتك ومهاراتك</h3>
              <p class="mt-2 text-sm text-white/85">نموذج يكتشف نقاط قوتك التقنية وأنماط عملك.</p>
            </div>
            <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
              <div class="text-white/80 text-sm">2</div>
              <h3 class="mt-2 font-semibold">نقترح فكرة مشروع جاهزة</h3>
              <p class="mt-2 text-sm text-white/85">عنوان، وصف، مميزات، تقنيات، وصعوبة مناسبة.</p>
            </div>
            <div class="rounded-2xl bg-black/20 p-5 border border-white/10">
              <div class="text-white/80 text-sm">3</div>
              <h3 class="mt-2 font-semibold">ابدأ التنفيذ مباشرة</h3>
              <p class="mt-2 text-sm text-white/85">روابط الدخول السريعة في الأعلى للطلاب والمشرف.</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="relative z-10 border-t border-white/10/">
    <div class="max-w-6xl mx-auto px-5 py-8 text-sm text-white/80 flex flex-wrap items-center justify-between gap-3">
      <p>© <span id="y"></span> MatchMyCode. كل الحقوق محفوظة.</p>
      <div class="flex items-center gap-4">
        <a href="#" class="hover:underline">الخصوصية</a>
        <a href="#" class="hover:underline">الشروط</a>
      </div>
    </div>
  </footer>

  <script>
    // year
    document.getElementById('y').textContent = new Date().getFullYear();
  </script>
</body>
</html>
