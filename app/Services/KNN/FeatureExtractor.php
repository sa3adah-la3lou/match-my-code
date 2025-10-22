<?php

namespace App\Services\KNN;

use App\Models\OptionChoice;

class FeatureExtractor
{
    /**
     * يحول answers[question_id => option_id] إلى متجه ميزات: trait_code => score
     */
    public function buildVector(array $answers): array
    {
        $vector = [];

        foreach ($answers as $questionId => $optionId) {
            $opt = OptionChoice::find($optionId);
            if (! $opt || ! is_array($opt->weights)) {
                continue;
            }

            foreach ($opt->weights as $trait => $value) {
                if (! is_numeric($value)) {
                    continue;
                }
                $vector[$trait] = ($vector[$trait] ?? 0) + (float) $value;
            }
        }

        return $vector; // مثال: ['ANL'=>7, 'IMP'=>3, ...]
    }
}
