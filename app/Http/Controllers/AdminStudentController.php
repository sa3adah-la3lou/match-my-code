<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\PersonalityTest;
use App\Models\PersonalityScore;
use App\Models\SuggestionRequest;
use App\Models\SavedProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminStudentController extends Controller
{
    // قائمة الطلاب (مع إحصاءات خفيفة)
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));

        $students = Student::query()
            ->with(['scores', 'savedProjects'])            // لعرض الشخصية العليا وعدد المشاريع المحفوظة
            ->withCount(['personalityTests'])             // لعرض عدد الاختبارات
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                   ->orWhere('email', 'like', "%{$q}%");
            })
            ->orderBy('id')
            ->paginate(12);

        return view('admin.students.index', compact('students', 'q'));
    }

    // نموذج إنشاء طالب
    public function create()
    {
        return view('admin.students.create');
    }

    // حفظ طالب جديد
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => ['required','string','max:100'],
            'email'          => ['required','email','max:255', Rule::unique('students','email')],
            'password_hash'  => ['required','string','min:8','confirmed'], // يحتاج password_hash_confirmation
            'available_time' => ['nullable','string','max:255'],
        ]);

        Student::create([
            'name'           => $data['name'],
            'email'          => $data['email'],
            'password_hash'  => Hash::make($data['password_hash']),
            'available_time' => $data['available_time'] ?? null,
        ]);

        return redirect()->route('admin.students.index')->with('ok', 'تم إنشاء الطالب بنجاح ✅');
    }

    // حذف طالب (مع تنظيف علاقاته الأساسية)
    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            // احذف العلاقات المرتبطة (إذا ما عندك onDelete('cascade'))
            PersonalityScore::where('student_id', $student->id)->delete();
            PersonalityTest::where('student_id', $student->id)->delete();
            SuggestionRequest::where('student_id', $student->id)->delete();
            SavedProject::where('student_id', $student->id)->delete();

            $student->delete();
        });

        return back()->with('ok', 'تم حذف الطالب بنجاح.');
    }
}
