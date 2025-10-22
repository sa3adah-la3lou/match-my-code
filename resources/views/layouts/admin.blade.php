<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'لوحة تحكم المشرف')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> {{-- حمّليه مرة وحدة عالمستوى العام --}}
    @stack('scripts')  {{-- مهم جداً! --}}
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">⚙️ Admin Panel</a>
            <div class="d-flex">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light">خروج</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-white shadow-sm vh-100 p-3">
                <h5>📂 القائمة</h5>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link">🏠 الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.students.index') }}" class="nav-link">👨‍🎓 إدارة الطلاب</a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.questions.index') }}" class="nav-link">📊 الاختبارات</a>
                    </li>
                    <li class="nav-item">
                     <a href="{{ route('admin.admins.index') }}" class="nav-link">👥 إدارة الأدمنز</a>
                    </li>
                </ul>
            </div>

            <!-- محتوى الصفحة -->
            <div class="col-md-10 p-4">
                @yield('content')
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
<footer class="bg-dark text-white text-center p-3 mt-4">
    <p class="mb-0">⚙️ نظام MatchMyCode | لوحة تحكم المشرف © {{ date('Y') }}</p>
</footer>
</html>