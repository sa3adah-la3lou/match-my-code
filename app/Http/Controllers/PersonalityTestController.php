<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\PersonalityTest;
use App\Models\PersonalityScore;
use Illuminate\Support\Facades\DB;
use App\Services\KNN\FeatureExtractor;
use App\Services\KNN\KNNClassifier;

class PersonalityTestController extends Controller
{
    // عرض صفحة الاختبار
    public function create()
    {
        $questions = Question::with('options')->get();
        return view('tests.create', compact('questions'));
    }

    // معالجة النتائج
    public function store(Request $request)
    {
        $request->validate([
            'answers' => 'required|array|min:1',
        ]);

        $studentId = session('student_id'); // أو auth()->id()

        // إنشاء سجل للاختبار
        $test = PersonalityTest::create([
            'student_id' => $studentId,
        ]);

        // 1) متجه الميزات من أوزان الخيارات
        $vector = (new FeatureExtractor())->buildVector($request->answers);

        // 2) تطبيق KNN لإنتاج توزيع نسب لكل شخصية
        $knn = (new KNNClassifier())->loadFromDb();
        $out = $knn->predictDistribution($vector); // ['distribution'=>['ANL'=>..,'IMP'=>..], 'neighbors'=>[]]

        $traits = (array) config('personality.traits', []);
        $dist   = $out['distribution']; // بعد التعديل صارت تشمل كل الترايتس، لكن لنؤمّن:

        // احذف القديم ثم خزّن سطر لكل trait مهما كانت نسبته
        DB::transaction(function () use ($studentId, $test, $traits, $dist) {
            PersonalityScore::where('student_id', $studentId)
                ->where('test_id', $test->id)->delete();

            foreach ($traits as $t) {
                PersonalityScore::create([
                    'student_id' => $studentId,
                    'test_id'    => $test->id,
                    'trait_code' => $t,
                    'percentage' => round((float)($dist[$t] ?? 0.0), 2),
                ]);
            }
        });

        // 4) توجيه لصفحة النتائج البيانية
        return redirect()->route('tests.results.traits', [
            'test_id'    => $test->id,
            'student_id' => $studentId,
        ])->with('success', '🎉 تم تحليل النتائج وتخزينها بنجاح!');
    }

    // صفحة عرض النتائج (للرسوم)
    public function showTraitResults(Request $request)
    {
        $request->validate([
            'test_id'    => 'required|integer',
            'student_id' => 'required|integer',
        ]);

        $scores = PersonalityScore::query()
            ->where('test_id', $request->test_id)
            ->where('student_id', $request->student_id)
            ->get();

        // ترتيب القيم حسب اللابلز المطلوبة في الرسوم:
        $order = ['ANL','IMP','EXP','CRE','ORG','COL','ARC'];
        $byCode = $scores->keyBy('trait_code');
        $orderedScores = array_map(
            fn($code) => (float) ($byCode[$code]->percentage ?? 0),
            $order
        );

        return view('tests.trait-results', [
            'scores'        => $scores,
            'orderedScores' => $orderedScores,
        ]);
    }
}