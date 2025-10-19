@extends('layouts.admin')

@section('title', 'لوحة تحكم المشرف')

@section('content')
    <h2>👋 أهلاً {{ session('admin_name') }}</h2>
    <p class="text-muted">مرحباً بك في لوحة تحكم النظام</p>

    <div class="row text-center">
        <div class="col-md-4 mb-3">
            <div class="card bg-primary text-white shadow">
                <div class="card-body">
                    <h4>👨‍🎓 {{ $studentsCount }}</h4>
                    <p>عدد الطلاب</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-success text-white shadow">
                <div class="card-body">
                    <h4>📊 {{ $testsCount }}</h4>
                    <p>عدد الاختبارات</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-warning text-white shadow">
                <div class="card-body">
                    <h4>💡 {{ $projectsCount }}</h4>
                    <p>عدد المشاريع</p>
                </div>
            </div>
        </div>
    </div>
@endsection