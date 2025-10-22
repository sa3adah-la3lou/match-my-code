<?php

namespace App\Services\KNN;

use App\Models\TrainingSample;

class KNNClassifier
{
    protected int $k;

    protected string $metric;

    protected float $epsilon;

    protected array $samples = []; // [['label'=>trait_code,'vector'=>[trait=>val]]]

    protected array $keys = [];

    protected array $means = [];

    protected array $stds = [];

    public function __construct(?int $k = null, ?string $metric = null, ?float $epsilon = null)
    {
        $this->k = $k ?? (int) config('knn.k', 5);
        $this->metric = $metric ?? (string) config('knn.metric', 'euclidean');
        $this->epsilon = $epsilon ?? (float) config('knn.epsilon', 1e-9);
    }

    public function loadFromDb(): self
    {
        $this->samples = [];
        $this->keys = [];

        $rows = TrainingSample::query()->get(['label', 'feature_vector']);
        foreach ($rows as $r) {
            $vec = is_array($r->feature_vector) ? $r->feature_vector : [];
            $this->samples[] = ['label' => $r->label, 'vector' => $vec];
            $this->keys = array_unique(array_merge($this->keys, array_keys($vec)));
        }

        $this->computeStandardization();

        return $this;
    }

    protected function computeStandardization(): void
    {
        $n = max(1, count($this->samples));
        foreach ($this->keys as $key) {
            $sum = 0.0;
            foreach ($this->samples as $s) {
                $sum += (float) ($s['vector'][$key] ?? 0.0);
            }
            $mean = $sum / $n;
            $this->means[$key] = $mean;

            $sq = 0.0;
            foreach ($this->samples as $s) {
                $v = (float) ($s['vector'][$key] ?? 0.0);
                $sq += ($v - $mean) ** 2;
            }
            $std = sqrt($sq / $n);
            $this->stds[$key] = $std > $this->epsilon ? $std : 1.0;
        }

        foreach ($this->samples as &$s) {
            $s['vector'] = $this->standardize($s['vector']);
        }
    }

    protected function expandKeysWithInput(array $inputVec): void
    {
        $new = array_diff(array_keys($inputVec), $this->keys);
        foreach ($new as $k) {
            $this->keys[] = $k;
            $this->means[$k] = 0.0;
            $this->stds[$k] = 1.0;
        }
    }

    protected function standardize(array $vector): array
    {
        $std = [];
        foreach ($this->keys as $key) {
            $v = (float) ($vector[$key] ?? 0.0);
            $mean = $this->means[$key] ?? 0.0;
            $dev = $this->stds[$key] ?? 1.0;
            $std[$key] = ($v - $mean) / ($dev ?: 1.0);
        }

        return $std;
    }

    protected function distance(array $a, array $b): float
    {
        if ($this->metric === 'cosine') {
            $dot = 0;
            $na = 0;
            $nb = 0;
            foreach ($this->keys as $k) {
                $va = $a[$k] ?? 0.0;
                $vb = $b[$k] ?? 0.0;
                $dot += $va * $vb;
                $na += $va * $va;
                $nb += $vb * $vb;
            }
            $den = (sqrt($na) * sqrt($nb)) ?: $this->epsilon;

            return 1.0 - ($dot / $den);
        }

        $sum = 0.0;
        foreach ($this->keys as $k) {
            $d = ($a[$k] ?? 0.0) - ($b[$k] ?? 0.0);
            $sum += $d * $d;
        }

        return sqrt($sum);
    }

    /**
     * يخرج توزيع نسب (0..100) لكل label = trait_code
     */
    // app/Services/KNN/KNNClassifier.php
    // ... داخل predictDistribution()

    public function predictDistribution(array $rawVector, ?int $k = null): array
    {
        $k = $k ?? $this->k;
        $traits = (array) config('personality.traits', []);

        if (empty($this->samples)) {
            // Fallback: نسب مباشرة من المتجه الخام
            return ['distribution' => $this->normalizeToPercent($rawVector, $traits), 'neighbors' => []];
        }

        $this->expandKeysWithInput($rawVector);
        $v = $this->standardize($rawVector);

        $ds = [];
        foreach ($this->samples as $idx => $s) {
            $d = $this->distance($v, $s['vector']);
            $ds[] = ['i' => $idx, 'label' => $s['label'], 'distance' => $d];
        }

        // كسر التحيّز عند التعادلات: اخلط قبل الفرز
        if (count($ds) > 1) {
            shuffle($ds);
        }
        usort($ds, fn ($a, $b) => $a['distance'] <=> $b['distance']);

        $top = array_slice($ds, 0, $k);
        $buckets = [];
        $neighbors = [];
        foreach ($top as $t) {
            $w = 1.0 / ($t['distance'] + $this->epsilon);
            $buckets[$t['label']] = ($buckets[$t['label']] ?? 0.0) + $w;
            $neighbors[] = [
                'label' => $t['label'],
                'distance' => round($t['distance'], 6),
                'weight' => round($w, 6),
            ];
        }

        // توزيع KNN على labels الموجودة بالجيران فقط
        $totalW = array_sum($buckets);
        $knnDist = [];
        if ($totalW > 0) {
            foreach ($buckets as $label => $w) {
                $knnDist[$label] = 100.0 * $w / $totalW;
            }
        }

        // توزيع خام من متجه المستخدم على كل الأبعاد (traits)
        $rawDist = $this->normalizeToPercent($rawVector, $traits);

        // مَزْج لضمان تغطية كل الشخصيات: dist = alpha*knn + (1-alpha)*raw
        $alpha = (float) config('knn.blend_alpha', 0.6);
        $final = array_fill_keys($traits, 0.0);

        // املأ من KNN حيث وُجد، ومن raw لباقي الأبعاد
        foreach ($traits as $t) {
            $vK = $knnDist[$t] ?? 0.0;
            $vR = $rawDist[$t] ?? 0.0;
            $final[$t] = $alpha * $vK + (1.0 - $alpha) * $vR;
        }

        // إعادة تطبيع للمئة مع تقريب
        $sum = array_sum($final);
        if ($sum > 0) {
            foreach ($final as $t => $p) {
                $final[$t] = round(100.0 * $p / $sum, 2);
            }
        } else {
            // لو صار صفر (نادر)، وزّع بالتساوي
            $n = max(1, count($traits));
            $eq = round(100.0 / $n, 2);
            foreach ($traits as $t) {
                $final[$t] = $eq;
            }
        }

        return ['distribution' => $final, 'neighbors' => $neighbors];
    }

    /** حوّل متجه خام إلى نسب مئوية على جميع الأبعاد */
    protected function normalizeToPercent(array $vec, array $traits): array
    {
        // استخدم القيمة المطلقة حتى ما تضيع إشارات سالبة لو موجودة
        $vals = [];
        foreach ($traits as $t) {
            $vals[$t] = (float) abs($vec[$t] ?? 0.0);
        }
        $sum = array_sum($vals);
        if ($sum <= 0) {
            $n = max(1, count($traits));
            $eq = round(100.0 / $n, 2);

            return array_fill_keys($traits, $eq);
        }
        $out = [];
        foreach ($traits as $t) {
            $out[$t] = 100.0 * $vals[$t] / $sum;
        }

        return $out;
    }
}
