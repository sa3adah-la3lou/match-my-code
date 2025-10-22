<?php

namespace App\Http\Controllers;

use App\Models\OpenAIRequestLog;
use App\Models\PersonalityScore;
use App\Models\SuggestionRequest;
use App\Services\Projects\ProjectGenerator;      // ⬅️ جديد
use Illuminate\Http\Request;       // ⬅️ جديد

class ProjectWizardController extends Controller
{
    /** Alias لتوافق الراوتات القديمة */
    public function wizard(Request $request)
    {
        return $this->create($request);
    }

    /** عرض نموذج المدخلات */
    public function create(Request $request)
    {
        $request->validate([
            'test_id' => 'required|integer',
            'student_id' => 'required|integer',
        ]);

        $distribution = $this->buildDistribution(
            (int) $request->test_id,
            (int) $request->student_id
        );

        $mode = $request->query('mode');
        $inputs = $request->query();

        return view('projects.wizard', [
            'distribution' => $distribution,
            'testId' => (int) $request->test_id,
            'studentId' => (int) $request->student_id,
            'mode' => $mode,
            'inputs' => $inputs,
        ]);
    }

    /** توليد المشروع أول مرة */
    public function store(Request $request, ProjectGenerator $generator)
    {
        $validated = $this->validateWizard($request);

        $distribution = $this->buildDistribution(
            (int) $validated['test_id'],
            (int) $validated['student_id']
        );

        $answers = [
            'domain_interests' => $validated['domain_interests'] ?? [],
            'target_user' => $validated['target_user'] ?? '',
            'problem' => $validated['problem'] ?? '',
            'time_frame' => $validated['time_frame'],
            'difficulty' => $validated['difficulty'],
            'platforms' => $validated['platforms'] ?? [],
            'tech_stack' => $validated['tech_stack'] ?? [],
            'data_sources' => $validated['data_sources'] ?? '',
            'constraints' => $validated['constraints'] ?? '',
            'learning_goals' => $validated['learning_goals'] ?? '',
            'deliverables' => $validated['deliverables'] ?? '',
        ];

        // 1) إنشاء طلب اقتراح لنحصل على req_id (يساعدنا بالـ logs)
        $req = SuggestionRequest::create([
            'student_id' => (int) $validated['student_id'],
            'test_id' => (int) $validated['test_id'],
            'skills' => json_encode([
                'domains' => $answers['domain_interests'],
                'stack' => $answers['tech_stack'],
            ], JSON_UNESCAPED_UNICODE),
            'duration' => $this->avgDaysFromTimeFrame($answers['time_frame']),
        ]);

        // 2) توليد المشروع (AI/محلي)
        $project = $generator->generate($distribution, $answers);
        if (empty($project['difficulty'])) {
            $project['difficulty'] = $this->mapDifficultyDisplay($answers['difficulty']);
        }

        // 3) تسجيل الـ Meta في جدول OpenAIRequestLog
        $meta = $project['_meta'] ?? ['status' => 'ERR', 'tokens_used' => null, 'latency_ms' => null];
        $status = ($project['_source'] ?? 'mock') === 'mock'
                ? 'ERR'
                : ($meta['status'] ?? 'ERR');

        try {
            OpenAIRequestLog::create([
                'req_id' => $req->id,
                'status' => $status,
                'tokens_used' => $meta['tokens_used'] ?? null,
                'latency_ms' => $meta['latency_ms'] ?? null,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Failed to create OpenAIRequestLog', ['error' => $e->getMessage()]);
        }

        // 4) حفظ المدخلات بالجلسة لأزرار "إعادة التوليد" و"تعديل المدخلات"
        $inputs = array_merge($answers, [
            'test_id' => (int) $validated['test_id'],
            'student_id' => (int) $validated['student_id'],
        ]);
        session(['wizard.inputs' => $inputs]);

        return view('projects.generated-project', [
            'project' => $project,
            'distribution' => $distribution,
            'inputs' => $inputs,
        ]);
    }

    /** إعادة توليد بنفس المدخلات السابقة */
    public function regenerate(Request $request, ProjectGenerator $generator)
    {
        $validated = $this->validateWizard($request);

        $distribution = $this->buildDistribution(
            (int) $validated['test_id'],
            (int) $validated['student_id']
        );

        $answers = [
            'domain_interests' => $validated['domain_interests'] ?? [],
            'target_user' => $validated['target_user'] ?? '',
            'problem' => $validated['problem'] ?? '',
            'time_frame' => $validated['time_frame'],
            'difficulty' => $validated['difficulty'],
            'platforms' => $validated['platforms'] ?? [],
            'tech_stack' => $validated['tech_stack'] ?? [],
            'data_sources' => $validated['data_sources'] ?? '',
            'constraints' => $validated['constraints'] ?? '',
            'learning_goals' => $validated['learning_goals'] ?? '',
            'deliverables' => $validated['deliverables'] ?? '',
        ];

        // لا نحتاج إنشاء SuggestionRequest جديد أثناء إعادة التوليد
        $project = $generator->generate($distribution, $answers);
        if (empty($project['difficulty'])) {
            $project['difficulty'] = $this->mapDifficultyDisplay($answers['difficulty']);
        }

        $inputs = array_merge($answers, [
            'test_id' => (int) $validated['test_id'],
            'student_id' => (int) $validated['student_id'],
        ]);
        session(['wizard.inputs' => $inputs]);

        return view('projects.generated-project', [
            'project' => $project,
            'distribution' => $distribution,
            'inputs' => $inputs,
        ]);
    }

    /* ---------------- Helpers ---------------- */

    private function validateWizard(Request $request): array
    {
        return $request->validate([
            'test_id' => 'required|integer',
            'student_id' => 'required|integer',
            'domain_interests' => 'nullable|array',
            'domain_interests.*' => 'string|max:50',
            'target_user' => 'nullable|string|max:200',
            'problem' => 'nullable|string|max:1000',
            'time_frame' => 'required|string|in:1-2w,3-4w,5-8w,>8w',
            'difficulty' => 'required|string|in:beginner,intermediate,advanced',
            'platforms' => 'nullable|array',
            'platforms.*' => 'in:web,mobile,desktop',
            'tech_stack' => 'nullable|array',
            'tech_stack.*' => 'string|max:50',
            'data_sources' => 'nullable|string|max:500',
            'constraints' => 'nullable|string|max:500',
            'learning_goals' => 'nullable|string|max:500',
            'deliverables' => 'nullable|string|max:500',
        ]);
    }

    private function buildDistribution(int $testId, int $studentId): array
    {
        $scores = PersonalityScore::query()
            ->where('test_id', $testId)
            ->where('student_id', $studentId)
            ->get(['trait_code', 'percentage']);

        $traitsOrder = config('personality.traits', ['ANL', 'IMP', 'EXP', 'CRE', 'ORG', 'COL', 'ARC']);
        $byCode = $scores->keyBy('trait_code');

        $distribution = [];
        foreach ($traitsOrder as $t) {
            $distribution[$t] = (float) ($byCode[$t]->percentage ?? 0.0);
        }

        return $distribution;
    }

    private function mapDifficultyDisplay(string $diff): string
    {
        return match ($diff) {
            'beginner' => '2 / 5',
            'advanced' => '4 / 5',
            default => '3 / 5', // intermediate
        };
    }

    private function avgDaysFromTimeFrame(string $tf): int
    {
        return match ($tf) {
            '1-2w' => 10,  // متوسط 7–14
            '3-4w' => 25,  // متوسط 21–28
            '5-8w' => 46,  // متوسط 35–56
            default => 60, // >8w
        };
    }
}
