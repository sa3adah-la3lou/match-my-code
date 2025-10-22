<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SavedProject;
use App\Models\Student;
use App\Models\SuggestionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaveGeneratedProjectController extends Controller
{
    public function store(Request $request)
    {
        $studentId = session('student_id');

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_days' => 'nullable',
            'features' => 'nullable',
            'rationale' => 'nullable|string',
            'req_id' => 'nullable|integer',
            'test_id' => 'nullable|integer',
            'student_id' => 'nullable|integer',
        ]);

        // features: array أو JSON
        $features = $data['features'] ?? null;
        if (is_string($features)) {
            $decoded = json_decode($features, true);
            $features = is_array($decoded) ? $decoded : null;
        }

        // duration_days: رقم أو null
        $duration = $data['duration_days'] ?? null;
        if (is_string($duration)) {
            $duration = trim($duration);
        }
        $duration = (is_numeric($duration) && ctype_digit((string) $duration)) ? (int) $duration : null;

        // req_id إذا غير موجود
        $reqId = $data['req_id'] ?? null;
        if (! $reqId) {
            $req = SuggestionRequest::create([
                'student_id' => $studentId,
                'test_id' => $request->input('test_id'),
                'skills' => null,
                'duration' => $duration,
            ]);
            $reqId = $req->id;
        }

        $project = DB::transaction(function () use ($data, $features, $reqId, $studentId, $duration) {
            $project = Project::create([
                'req_id' => $reqId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'duration' => $duration,
                'features' => $features,
                'rationale' => $data['rationale'] ?? null,
            ]);

            if ($studentId) {
                SavedProject::updateOrCreate(
                    ['student_id' => $studentId, 'project_id' => $project->id],
                    ['saved_at' => now()]
                );
            }

            return $project;
        });

        // ✅ التوجيه إلى الداشبورد + فلاش مسج
        // عدّل اسم الراوت إذا كان عندك 'student.dashboard' أو غيره
        return redirect()
            ->route('dashboard', ['highlight_project' => $project->id]) // اختياري: بارام لهدف هايلايت
            ->with('success', 'تم توليد المشروع بنجاح وحُفِظ في قائمة مشاريعي.')
            ->with('saved_project_id', $project->id)
            ->with('just_generated', true);
    }
}
