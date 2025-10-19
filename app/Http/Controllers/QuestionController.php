<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\OptionChoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));

        $query = Question::query()
            ->withCount('options')
            ->orderBy('order_index');

        if ($q !== '') {
            $query->where('text', 'like', "%{$q}%");
        }

        $questions = $query->paginate(12);

        return view('admin.questions.index', compact('questions'));
    }

    public function create()
    {
        $traitCodes = config('traits.codes', []);
        return view('admin.questions.form', [
            'mode'       => 'create',
            'question'   => new Question(),
            'options'    => collect([]),
            'traitCodes' => $traitCodes,
        ]);
    }

    public function store(Request $request)
    {
        $traitCodes = config('traits.codes', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);

        $data = $request->validate([
            'text'        => ['required', 'string', 'max:1000'],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'test_id'     => ['nullable', 'integer'],

            'options'                 => ['required', 'array', 'min:1'],
            'options.*.option_text'   => ['required', 'string', 'max:1000'],
            'options.*.order_index'   => ['nullable', 'integer', 'min:0'],
            'options.*.is_selected'   => ['nullable', 'boolean'],
            // كانت required|array -> خففناها
            'options.*.weights'       => ['nullable', 'array'],
        ]);

        // تطبيع الأوزان: احتفظ فقط بالأكواد المعروفة واملأ المفقود بـ 0
        foreach ($data['options'] as &$opt) {
            $incoming = isset($opt['weights']) && is_array($opt['weights']) ? $opt['weights'] : [];
            $norm = [];
            foreach ($traitCodes as $code) {
                $raw = $incoming[$code] ?? 0;
                $norm[$code] = is_numeric($raw) ? (float)$raw : 0;
            }
            $opt['weights'] = $norm;
        }
        unset($opt);

        DB::transaction(function () use ($data) {
            $question = Question::create([
                'text'        => $data['text'],
                'order_index' => $data['order_index'] ?? 0,
                'test_id'     => $data['test_id'] ?? null,
            ]);

            foreach ($data['options'] as $i => $opt) {
                OptionChoice::create([
                    'question_id' => $question->id,
                    'option_text' => $opt['option_text'],
                    'weights'     => $opt['weights'], // يُخزَّن JSON عبر $casts
                    'order_index' => $opt['order_index'] ?? $i,
                    'is_selected' => (bool)($opt['is_selected'] ?? false),
                ]);
            }
        });

        return redirect()->route('admin.questions.index')->with('ok', 'تمت إضافة السؤال بنجاح.');
    }


    public function edit(Question $question)
    {
        $question->load('options');
        $traitCodes = config('traits.codes', []);

        return view('admin.questions.form', [
            'mode'       => 'edit',
            'question'   => $question,
            'options'    => $question->options->sortBy('order_index'),
            'traitCodes' => $traitCodes,
        ]);
    }

    public function update(Request $request, Question $question)
    {
        $traitCodes = config('traits.codes', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);

        $data = $request->validate([
            'text'        => ['required', 'string', 'max:1000'],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'test_id'     => ['nullable', 'integer'],

            'options'                 => ['required', 'array', 'min:1'],
            'options.*.id'            => ['nullable', 'integer', 'exists:option_choices,id'],
            'options.*.option_text'   => ['required', 'string', 'max:1000'],
            'options.*.order_index'   => ['nullable', 'integer', 'min:0'],
            'options.*.is_selected'   => ['nullable', 'boolean'],
            // كانت required|array -> خففناها
            'options.*.weights'       => ['nullable', 'array'],
        ]);

        // تطبيع الأوزان
        foreach ($data['options'] as &$opt) {
            $incoming = isset($opt['weights']) && is_array($opt['weights']) ? $opt['weights'] : [];
            $norm = [];
            foreach ($traitCodes as $code) {
                $raw = $incoming[$code] ?? 0;
                $norm[$code] = is_numeric($raw) ? (float)$raw : 0;
            }
            $opt['weights'] = $norm;
        }
        unset($opt);

        DB::transaction(function () use ($data, $question) {
            $question->update([
                'text'        => $data['text'],
                'order_index' => $data['order_index'] ?? 0,
                'test_id'     => $data['test_id'] ?? null,
            ]);

            $keptIds = [];

            foreach ($data['options'] as $i => $opt) {
                if (!empty($opt['id'])) {
                    $option = OptionChoice::where('id', $opt['id'])
                        ->where('question_id', $question->id)
                        ->firstOrFail();

                    $option->update([
                        'option_text' => $opt['option_text'],
                        'weights'     => $opt['weights'],
                        'order_index' => $opt['order_index'] ?? $i,
                        'is_selected' => (bool)($opt['is_selected'] ?? false),
                    ]);

                    $keptIds[] = $option->id;
                } else {
                    $option = OptionChoice::create([
                        'question_id' => $question->id,
                        'option_text' => $opt['option_text'],
                        'weights'     => $opt['weights'],
                        'order_index' => $opt['order_index'] ?? $i,
                        'is_selected' => (bool)($opt['is_selected'] ?? false),
                    ]);

                    $keptIds[] = $option->id;
                }
            }

            OptionChoice::where('question_id', $question->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        return redirect()->route('admin.questions.edit', $question)->with('ok', 'تم تحديث السؤال وخياراته.');
    }


    public function destroy(Question $question)
    {
        DB::transaction(function () use ($question) {
            $question->options()->delete();
            $question->delete();
        });

        return redirect()->route('admin.questions.index')->with('ok', 'تم حذف السؤال.');
    }
}
