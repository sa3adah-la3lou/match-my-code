<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'تسجيل دخول المشرف')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column" style="min-height: 100vh;">

    <!-- الهيدر -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">📘 MatchMyCode</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto d-flex align-items-center">
                    @if(session('student_id'))
                        <li class="nav-item">
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="nav-link btn btn-link text-white" style="text-decoration: none;">
                                    تسجيل الخروج
                                </button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item ms-2">
                            <a class="btn btn-outline-light" href="{{ route('students.create') }}">
                                <i class="bi bi-person-plus"></i> تسجيل
                            </a>
                        </li>
                        <li class="nav-item ms-3">
                            <a class="btn btn-outline-light" href="{{ route('login.form') }}">
                                <i class="bi bi-box-arrow-in-right"></i> تسجيل الدخول
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
    <!-- المحتوى -->
    <div class="container py-4">
        @yield('content')
    </div>
     <!-- ✅ Footer -->
    <footer class="bg-dark text-white text-center p-3 mt-auto">
        <p class="mb-0">⚙️ نظام MatchMyCode | جميع الحقوق محفوظة© {{ date('Y') }}</p>
    </footer>
    @yield('scripts')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
