<?php

namespace App\Http\Controllers;

use App\Services\ProjectIdeas\Generator;
use Illuminate\Http\Request;

class ProjectAIController extends Controller
{
    public function random(Request $request)
    {
        // توزيع متساوٍ للشخصيات السبعة
        $traits  = ['ANL','IMP','EXP','CRE','ORG','COL','ARC'];
        $weights = array_fill_keys($traits, round(100 / count($traits), 2));

        // تلميح اختياري من الكويري
        $hint = (string) $request->query('hint', '');

        // توليد الفكرة (المزوّد يُحدَّد من .env)
        $project = app(Generator::class)->generate([
            'traits'=> $traits,
            'weights'       => $weights,
            'duration_days' => 30,
            'hint'          => $hint,
        ]);

        // project يحتوي دائمًا على: title, description, duration_days, features[], tech_stack[], difficulty, rationale, _source
        return view('projects.generated', compact('project'))
            ->with('warn', $project['_source'] !== 'openrouter' ? 'تم عرض مقترح افتراضي (Mock). يمكنك تفعيل OpenRouter من .env' : null);
    }
}