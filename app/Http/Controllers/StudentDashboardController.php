<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Project;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index()
    {
        // الطالب الحالي (من الـ session مو من الـ Auth facade)
        $studentId = session('student_id');
        $student   = Student::find($studentId);

        if (!$student) {
            return redirect()->route('login.form')->withErrors(['auth' => 'الرجاء تسجيل الدخول أولاً']);
        }

        // إحصائيات
        $testsCount    = $student->personalityTests()->count();
        $projectsCount = $student->suggestionRequests()->with('projects')->get()->pluck('projects')->flatten()->count();
        $savedCount    = $student->savedProjects()->count();

        // آخر 3 مشاريع
        $latestProjects = Project::latest()->take(3)->get();

        // جمع نتائج الشخصية
        $scoresRaw = $student->scores()->pluck('percentage', 'trait_code')->toArray();
        $orderedScores = [
            $scoresRaw['ANL'] ?? 0,
            $scoresRaw['IMP'] ?? 0,
            $scoresRaw['EXP'] ?? 0,
            $scoresRaw['CRE'] ?? 0,
            $scoresRaw['ORG'] ?? 0,
            $scoresRaw['COL'] ?? 0,
            $scoresRaw['ARC'] ?? 0,
        ];

        return view('dashboard.index', compact(
            'student',
            'testsCount',
            'projectsCount',
            'savedCount',
            'latestProjects',
            'orderedScores'
        ));
    }
}
