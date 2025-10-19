<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PersonalityScore;
use App\Services\Projects\ProjectGenerator;

class ProjectWizardController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'test_id'    => 'required|integer',
            'student_id' => 'required|integer',
        ]);

        // قراءة توزيع الشخصيات من DB
        $scores = PersonalityScore::query()
            ->where('test_id', $request->test_id)
            ->where('student_id', $request->student_id)
            ->get(['trait_code','percentage']);

        // ترتيب حسب الأكواد الرسمية
        $traitsOrder = config('personality.traits', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);
        $byCode = $scores->keyBy('trait_code');
        $distribution = [];
        foreach ($traitsOrder as $t) {
            $distribution[$t] = (float) ($byCode[$t]->percentage ?? 0.0);
        }

        // وضع "توليد سريع"؟ سنملأ قيم افتراضية في الفيو عند وجود mode=quick
        $mode = $request->query('mode');

        return view('projects.wizard', [
            'distribution' => $distribution,
            'testId'       => (int) $request->test_id,
            'studentId'    => (int) $request->student_id,
            'mode'         => $mode,
        ]);
    }

    public function store(Request $request, ProjectGenerator $generator)
    {
        $validated = $request->validate([
            'test_id'         => 'required|integer',
            'student_id'      => 'required|integer',
            'domain_interests'=> 'array',
            'target_user'     => 'nullable|string|max:200',
            'problem'         => 'nullable|string|max:1000',
            'time_frame'      => 'required|string|in:1-2w,3-4w,5-8w,>8w',
            'difficulty'      => 'required|string|in:beginner,intermediate,advanced',
            'platforms'       => 'array',
            'tech_stack'      => 'array',
            'data_sources'    => 'nullable|string|max:500',
            'constraints'     => 'nullable|string|max:500',
            'learning_goals'  => 'nullable|string|max:500',
            'deliverables'    => 'nullable|string|max:500',
        ]);
        $difficultyMap = ['beginner' => '2 / 5', 'intermediate' => '3 / 5', 'advanced' => '4 / 5'];
        $project['difficulty'] = $difficultyMap[$validated['difficulty']] ?? '3 / 5';
        // أحضر توزيع الشخصيات
        $scores = PersonalityScore::query()
            ->where('test_id', $validated['test_id'])
            ->where('student_id', $validated['student_id'])
            ->get(['trait_code','percentage']);

        $traitsOrder = config('personality.traits', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);
        $byCode = $scores->keyBy('trait_code');
        $distribution = [];
        foreach ($traitsOrder as $t) {
            $distribution[$t] = (float) ($byCode[$t]->percentage ?? 0.0);
        }

        // ابني حزمة المدخلات
        $answers = [
            'domain_interests' => $validated['domain_interests'] ?? [],
            'target_user'      => $validated['target_user'] ?? '',
            'problem'          => $validated['problem'] ?? '',
            'time_frame'       => $validated['time_frame'],
            'difficulty'       => $validated['difficulty'],
            'platforms'        => $validated['platforms'] ?? [],
            'tech_stack'       => $validated['tech_stack'] ?? [],
            'data_sources'     => $validated['data_sources'] ?? '',
            'constraints'      => $validated['constraints'] ?? '',
            'learning_goals'   => $validated['learning_goals'] ?? '',
            'deliverables'     => $validated['deliverables'] ?? '',
        ];

        // جرّب مزوّد الذكاء الاصطناعي (إن متوفر)، وإلا توليد محلي
        $project = $generator->generate($distribution, $answers);
        
        return view('projects.generated-project', [
            'project'     => $project,
            'distribution'=> $distribution,
        ]);
    }
}
