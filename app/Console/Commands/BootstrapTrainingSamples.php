<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Training\TrainingDataGenerator;
use Carbon\Carbon;

class BootstrapTrainingSamples extends Command
{
   protected $signature = 'training:bootstrap
    {--students=0 : إجمالي العينات (إذا per-label=0)}
    {--per-label=200 : عدد العينات لكل شخصية (أفضل لضمان التوازن)}
    {--drop-existing : احذف الموجود أولاً}';
    protected $description = 'Generate synthetic training samples from DB questions/options into training_samples table';

    public function handle(TrainingDataGenerator $gen): int
    {
        $drop     = (bool) $this->option('drop-existing');
        $perLabel = (int) $this->option('per-label');
        $students = (int) $this->option('students');

        $this->info('📥 Building question map from DB...');
        $qmap = $gen->buildQuestionMap();
        if (empty($qmap)) {
            $this->error('لا يوجد أسئلة مع خيارات/أوزان.');
            return self::FAILURE;
        }

        // اختر وضع التوليد
        if ($perLabel > 0) {
            $this->info("🛠️ Synthesizing balanced {$perLabel} per label...");
            $samples = $gen->synthBatchPerLabel($qmap, $perLabel);
        } else {
            $students = $students > 0 ? $students : 1200;
            $this->info("🛠️ Synthesizing {$students} samples...");
            $samples = $gen->synthBatch($qmap, $students);
        }

        // TRUNCATE خارج المعاملة
        if ($drop) {
            $this->warn('🧹 تفريغ training_samples...');
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            DB::table('training_samples')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        DB::beginTransaction();
        try {
            $now = now()->toDateTimeString();
            foreach (array_chunk($samples, 1000) as $chunk) {
                $rows = [];
                foreach ($chunk as $s) {
                    $rows[] = [
                        'label'          => $s['label'],
                        'feature_vector' => json_encode($s['feature_vector'], JSON_UNESCAPED_UNICODE),
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
                DB::table('training_samples')->insert($rows);
            }
            DB::commit();
            $this->info('✅ تم إدراج '.count($samples).' عيّنة.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) DB::rollBack();
            $this->error('❌ فشل الإدخال: '.$e->getMessage());
            return self::FAILURE;
        }
    }

}