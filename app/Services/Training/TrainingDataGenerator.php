<?php

namespace App\Services\Training;

use App\Models\Question;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class TrainingDataGenerator
{
    protected array $traits;

    protected float $noiseMin;

    protected float $noiseMax;

    public function __construct()
    {
        $this->traits = config('personality.traits', []);
        $this->noiseMin = (float) config('personality.noise_min', 0.05);
        $this->noiseMax = (float) config('personality.noise_max', 0.15);
    }

    /**
     * يبني خريطة الأسئلة -> خياراتها مع أوزانها (من DB)
     * يفترض: Question::with('options')، وكل OptionChoice لديه عمود JSON: weights (cast=array)
     *
     * @return array<int, array<int, array<string,float>>> // [question_id => [ [trait=>weight]... ]]
     */
    public function buildQuestionMap(): array
    {
        /** @var Collection<int, \App\Models\Question> $questions */
        $questions = Question::with('options')->get();

        $qmap = [];
        foreach ($questions as $q) {
            $opts = [];
            foreach ($q->options as $opt) {
                $weights = is_array($opt->weights) ? $opt->weights : [];
                // أبقِ فقط الأكواد المعتمدة، وحوّل لقيم رقمية
                $clean = [];
                foreach ($this->traits as $t) {
                    $clean[$t] = (float) ($weights[$t] ?? 0.0);
                }
                $opts[] = $clean;
            }
            if (! empty($opts)) {
                $qmap[$q->id] = $opts;
            }
        }

        return $qmap;
    }

    /**
     * يولّد عيّنة تدريب واحدة (label + feature_vector)
     */
    public function synthOne(array $qmap, ?string $primaryTrait = null): array
    {
        $traits = $this->traits;
        $primary = $primaryTrait ?: Arr::random($traits);

        // متجه الميزات
        $fv = array_fill_keys($traits, 0.0);

        foreach ($qmap as $questionId => $options) {
            // options: array of assoc trait=>weight
            $base = array_map(fn ($w) => (float) ($w[$primary] ?? 0.0), $options);

            // ضوضاء
            $probs = [];
            foreach ($base as $b) {
                $noise = random_float($this->noiseMin, $this->noiseMax);
                $probs[] = max(0.0, $b + $noise);
            }
            $sum = array_sum($probs);
            if ($sum <= 0) {
                // كل الأوزان صفر -> توزيع منتظم
                $count = max(1, count($probs));
                $probs = array_fill(0, $count, 1.0 / $count);
            } else {
                $probs = array_map(fn ($p) => $p / $sum, $probs);
            }

            // اختيار خيار واحد حسب probs
            $choiceIdx = $this->weightedChoiceIndex($probs);

            // جمع الأوزان إلى المتجه
            foreach ($traits as $t) {
                $fv[$t] += (float) ($options[$choiceIdx][$t] ?? 0.0);
            }
        }

        return [
            'label' => $primary,
            'feature_vector' => $fv,
        ];
    }

    /**
     * يولّد N عيّنة تدريب
     *
     * @return array<int, array{label:string,feature_vector:array<string,float>}>
     */
    public function synthBatch(array $qmap, int $count): array
    {
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = $this->synthOne($qmap);
        }

        return $out;
    }

    public function synthBatchPerLabel(array $qmap, int $perLabel): array
    {
        $traits = $this->traits;
        $all = [];
        foreach ($traits as $t) {
            for ($i = 0; $i < $perLabel; $i++) {
                $all[] = $this->synthOne($qmap, $t);
            }
        }
        shuffle($all); // بعثر قبل الإدراج

        return $all;
    }

    protected function weightedChoiceIndex(array $probs): int
    {
        $r = (mt_rand() / mt_getrandmax());
        $cum = 0.0;
        foreach ($probs as $i => $p) {
            $cum += $p;
            if ($r <= $cum) {
                return $i;
            }
        }

        return count($probs) - 1;
    }
}

/**
 * مولّد عشوائي بسيط لعدد كسري ضمن مجال
 */
if (! function_exists('random_float')) {
    function random_float(float $min, float $max): float
    {
        return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
    }
}
