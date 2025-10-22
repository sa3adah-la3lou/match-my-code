<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\PersonalityTest;
use App\Models\Project;
use App\Models\Student;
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

        session([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
        ]);

        return back()->withErrors(['email' => 'البريد أو كلمة السر غير صحيحة ❌']);
    }

    public function logout()
    {
        session()->forget(['admin_id', 'admin_name']);

        return redirect()->route('admin.login.form')->with('success', 'تم تسجيل الخروج ✔');
    }

    public function dashboard()
    {
        $studentsCount = Student::count();
        $testsCount = PersonalityTest::count();
        $projectsCount = Project::count();

        return view('admin.dashboard', compact('studentsCount', 'testsCount', 'projectsCount'));
    }

    public function student()
    {
        // جلب الطلاب مع عدد الاختبارات وعدد المشاريع
        $students = Student::withCount(['personalityTests', 'suggestionRequests', 'savedProjects'])->get();

        return view('admin.students', compact('students'));
    }
}
