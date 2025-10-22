<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    // ✅ عرض صفحة التسجيل
    public function create()
    {
        return view('students.create');
    }

    // ✅ تخزين بيانات الطالب
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:students,email',
            'password' => 'required|min:6|confirmed',
        ]);

        Student::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
        ]);

        return redirect()->route('login.form')->with('success', 'تم تسجيلك بنجاح 🎉 يرجى تسجيل الدخول الآن');
    }

    // ✅ عرض صفحة تسجيل الدخول
    public function loginForm()
    {
        return view('students.login');
    }

    // ✅ التحقق من تسجيل الدخول
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $student = Student::where('email', $request->email)->first();

        if ($student && Hash::check($request->password, $student->password_hash)) {
            // خزّن بياناته بالجلسة
            session([
                'student_id' => $student->id,
                'student_name' => $student->name,
            ]);

            return redirect()->route('dashboard')->with('success', 'تم تسجيل الدخول بنجاح! 🎉');
        }

        return back()->withErrors(['email' => 'البريد الإلكتروني أو كلمة السر غير صحيحة ❌'])->withInput();
    }

    // ✅ تسجيل الخروج
    public function logout()
    {
        session()->forget(['student_id', 'student_name']);

        return redirect()->route('login.form')->with('success', 'تم تسجيل الخروج 👋');
    }
}
