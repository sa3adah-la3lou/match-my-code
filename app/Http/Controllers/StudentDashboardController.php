<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Student;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $studentId = session('student_id');

        $student = Student::with([
            'scores' => fn($q) => $q->orderByDesc('created_at'),
            'savedProjects',
            'personalityTests',
            'suggestionRequests.projects',
        ])->find($studentId);

        if (! $student) {
            return redirect()->route('login.form')->withErrors(['auth' => 'الرجاء تسجيل الدخول أولاً']);
        }

        // الإحصائيات
        $testsCount    = $student->personalityTests->count();
        $projectsCount = $student->suggestionRequests->pluck('projects')->flatten()->count();
        $savedCount    = $student->savedProjects->count();

        // آخر مشاريع (اختياري للعرض السريع)
        $latestProjects = Project::latest()->take(3)->get();

        // بيانات الرسوم
        $scoresRaw = $student->scores->pluck('percentage', 'trait_code')->toArray();
        $orderedScores = [
            $scoresRaw['ANL'] ?? 0,
            $scoresRaw['IMP'] ?? 0,
            $scoresRaw['EXP'] ?? 0,
            $scoresRaw['CRE'] ?? 0,
            $scoresRaw['ORG'] ?? 0,
            $scoresRaw['COL'] ?? 0,
            $scoresRaw['ARC'] ?? 0,
        ];

        // تجميع نتائج الاختبارات حسب test_id وترتيبها من الأحدث
        $groupedScores = $student->scores
            ->groupBy('test_id')
            ->sortByDesc(fn($group) => $group->max('created_at'));

        // المشاريع المحفوظة مرتبة حسب saved_at
        $savedProjects = $student->savedProjects()
            ->with('project')
            ->orderByDesc('id')
            ->get();

        return view('dashboard.index', compact(
            'student',
            'testsCount',
            'projectsCount',
            'savedCount',
            'latestProjects',
            'orderedScores',
            'groupedScores',
            'savedProjects'
        ));
    }
}
