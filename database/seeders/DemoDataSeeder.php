<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use App\Models\Project;
use App\Models\SavedProject;
use App\Models\PersonalityTest;
use App\Models\SuggestionRequest;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // إنشاء طالب تجريبي
        $student = Student::create([
            'name' => 'سعادة',
            'email' => 'student@test.com',
            'password_hash' => Hash::make('123456'),
            'available_time' => 10,
        ]);

        // اختبار شخصية تجريبي
        PersonalityTest::create([
            'student_id' => $student->id,
        ]);

        // طلب مشروع تجريبي
        $req = SuggestionRequest::create([
            'student_id' => $student->id,
            'test_id' => 1,
            'skills' => json_encode(['PHP', 'Laravel']),
            'duration' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // إنشاء 3 مشاريع تجريبية
        $projects = Project::factory()->count(3)->create([
            'req_id' => $req->id,
        ]);

        // حفظ أول مشروع عند الطالب
        SavedProject::create([
            'student_id' => $student->id,
            'project_id' => $projects->first()->id,
            'saved_at' => now(),
        ]);
    }
}
