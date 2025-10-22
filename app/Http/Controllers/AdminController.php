<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\PersonalityTest;
use App\Models\Project;
use App\Models\Student;
use App\Services\Analytics\OpenAIRequestAnalytics; // ⬅️ جديد
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $admin = Admin::where('email', $request->email)->first();

        if ($admin && Hash::check($request->password, $admin->password_hash)) {
            session(['admin_id' => $admin->id, 'admin_name' => $admin->name]);
            return redirect()->route('admin.dashboard')->with('success', 'تم تسجيل الدخول بنجاح ✅');
        }

        // ملاحظة: كان عندك كتابة Session حتى عند الفشل — حذفتها
        return back()->withErrors(['email' => 'البريد أو كلمة السر غير صحيحة ❌']);
    }

    public function logout()
    {
        session()->forget(['admin_id', 'admin_name']);
        return redirect()->route('admin.login.form')->with('success', 'تم تسجيل الخروج ✔');
    }

    public function dashboard(OpenAIRequestAnalytics $analytics) // ⬅️ حقن الخدمة
    {
        $studentsCount = Student::count();
        $testsCount    = PersonalityTest::count();
        $projectsCount = Project::count();

        // الإحصائية من جدول اللوج: آخر 14 يوم
        $genDaily = $analytics->dailyGenerationCounts(14, 'Asia/Dubai');

        // (اختياري) توزيع آخر 24 ساعة
        $genHourly = $analytics->hourlyLast24h('Asia/Dubai');

        return view('admin.dashboard', compact(
            'studentsCount', 'testsCount', 'projectsCount', 'genDaily', 'genHourly'
        ));
    }

    public function student()
    {
        $students = Student::withCount(['personalityTests', 'suggestionRequests', 'savedProjects'])->get();
        return view('admin.students', compact('students'));
    }
}
