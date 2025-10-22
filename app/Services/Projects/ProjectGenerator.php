<?php

// app/Services/Projects/ProjectGenerator.php

namespace App\Services\Projects;

use App\Services\AI\OpenRouterClient;

class ProjectGenerator
{
    protected OpenRouterClient $ai;

    public function __construct(OpenRouterClient $ai)
    {
        $this->ai = $ai;
    }

    /**
     * $distribution: ['ANL'=>%, 'IMP'=>% ...]
     * $answers: مصفوفة الويزارد
     * يعيد مواصفات مشروع منظمة
     */
    public function generate(array $distribution, array $answers): array
    {
        // نجرب الذكاء الاصطناعي
        $aiOut = $this->tryAI($distribution, $answers);

        // نفك نتيجة tryAI مهما كان شكلها
        $spec = [];
        $source = 'mock';
        $meta = ['status' => 'ERR', 'tokens_used' => null, 'latency_ms' => null];

        if (is_array($aiOut)) {
            // إما أن ترجع tryAI بنية غنية: ['spec'=>..., '_meta'=>..., '_source'=>...]
            if (isset($aiOut['spec']) && is_array($aiOut['spec'])) {
                $spec = $aiOut['spec'];
                $meta = $aiOut['_meta'] ?? $aiOut['meta'] ?? $meta;
                $source = $aiOut['_source'] ?? $aiOut['source'] ?? 'openrouter';
            }
            // أو قد تعيد الـ Spec مباشرة (title/features/...)
            elseif (isset($aiOut['title']) || isset($aiOut['features'])) {
                $spec = $aiOut;
                $meta = $aiOut['_meta'] ?? $meta;
                $source = $aiOut['_source'] ?? 'openrouter';
            }
        }

        if (! empty($spec['title'])) {
            $spec = $this->normalizeSpec($spec);
            $spec = array_merge(
                $spec,
                $this->durationInfo($answers['time_frame'] ?? null, $spec['duration'] ?? null),
                $this->difficultyInfo($answers['difficulty'] ?? null)
            );
            // نضمن وجود الميتاداتا/المصدر
            $spec['_source'] = $source ?: 'openrouter';
            $spec['_meta'] = [
                'status' => $meta['status'] ?? 'OK',
                'tokens_used' => $meta['tokens_used'] ?? null,
                'latency_ms' => $meta['latency_ms'] ?? null,
            ];

            return $spec;
        }

        // ——— Fallback محلي ———
        $spec = $this->normalizeSpec($this->generateLocal($distribution, $answers));
        $spec = array_merge(
            $spec,
            $this->durationInfo($answers['time_frame'] ?? null, $spec['duration'] ?? null),
            $this->difficultyInfo($answers['difficulty'] ?? null)
        );

        // ميتاداتا افتراضية للتوليد المحلي
        $spec['_source'] = 'mock';
        $spec['_meta'] = ['status' => 'ERR', 'tokens_used' => null, 'latency_ms' => null];

        return $spec;
    }

    protected function difficultyInfo(?string $difficulty): array
    {
        $mapText = [
            'beginner' => 'مبتدئ',
            'intermediate' => 'متوسط',
            'advanced' => 'متقدم',
        ];
        $mapScore = [
            'beginner' => '2 / 5',
            'intermediate' => '3 / 5',
            'advanced' => '4 / 5',
        ];

        $key = $difficulty ?: 'intermediate';

        return [
            'difficulty' => $mapText[$key] ?? 'متوسط',
            'difficulty_score' => $mapScore[$key] ?? '3 / 5',
        ];
    }

    /* ===========================
     *      الذكاء الاصطناعي
     * =========================== */
    protected function tryAI(array $dist, array $ans): array
    {
        if (! $this->ai->isReady()) {
            \Log::info('AI disabled: missing api key');

            return [];
        }

        // سكيما مختصرة ومحدّدة لمنع الردود الطويلة/الناقصة
        $jsonSchema = <<<'JSON'
{
  "title": "string",
"description": "string (2–4 sentences, <= 360 chars)",
  "duration": "string (one of: 1-2w, 3-4w, 5-8w, >8w)",
  "platforms": ["string"],
  "tech_stack": ["string"],
  "features": ["string"],
  "milestones": ["string"],
  "risks": ["string"],
  "metrics": ["string"],
  "datasets": ["string"],
  "extensions": ["string"],
  "notes": ["string"]
}
JSON;

        // ملاحظة: مفاتيح إنجليزية وقيم بالعربية + ممنوع أي نص خارج JSON
        $system = 'You are a senior software mentor. Return ONLY VALID JSON that strictly matches the schema. \
- Do NOT include any extra text or code fences. \
- Do NOT use trailing commas. \
- Keep arrays within the indicated limits. \
- Description must be 2–4 Arabic sentences (<= 360 chars). \
- Language: Arabic.';

        $prompt =
            'Personality distribution (0–100): '.json_encode($dist, JSON_UNESCAPED_UNICODE).
            "\nAnswers: ".json_encode($ans, JSON_UNESCAPED_UNICODE).
            "\nStrictly match this schema (Arabic values):\n".$jsonSchema;

        $resp = $this->ai->complete($prompt, $system);

        // قد تكون نسخ سابقة ترجع نص فقط
        if (is_string($resp)) {
            $spec = $this->parseJson($resp);

            return is_array($spec) ? $this->whitelistKeys($spec) : [];
        }

        if (! is_array($resp) || empty($resp['ok'])) {
            \Log::warning('AI generation failed', ['resp' => $resp]);

            return [];
        }

        $content = $resp['content'] ?? '';

        // 1) تفكيك JSON
        $spec = $this->parseJson($content);

        // 2) double-encoded أو مصفوفة عناصر
        if (! is_array($spec)) {
            $once = json_decode($content, true);
            if (is_string($once)) {
                $spec = $this->parseJson($once);
            } elseif (is_array($once)) {
                $spec = $once;
            }
        }

        // لو رجع [ { ... } ] خذ الأول
        if (is_array($spec) && array_is_list($spec)) {
            $spec = $spec[0] ?? [];
        }

        if (! is_array($spec) || empty($spec)) {
            \Log::warning('AI JSON parse failed', [
                'sample' => mb_substr($content, 0, 400, 'UTF-8'),
            ]);

            return [];
        }

        // طبّق whitelist على المفاتيح
        return $this->whitelistKeys($spec);
    }

    private function whitelistKeys(array $spec): array
    {
        $allowed = [
            'title', 'description', 'duration', 'platforms', 'tech_stack', 'features',
            'milestones', 'risks', 'metrics', 'datasets', 'extensions', 'notes',
        ];
        $out = [];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $spec)) {
                $out[$k] = $spec[$k];
            }
        }

        return $out;
    }

    /* ===========================
     *   التوليد المحلي (بديل)
     * =========================== */
    protected function generateLocal(array $dist, array $ans): array
    {
        $traits = $this->traitsFromDist($dist);
        $top = $this->topTraits($dist, 3);
        $domains = ! empty($ans['domain_interests']) ? array_values($ans['domain_interests']) : ['Web'];
        $platforms = ! empty($ans['platforms']) ? array_values($ans['platforms']) : ['web'];
        $stack = ! empty($ans['tech_stack']) ? array_values($ans['tech_stack']) : $this->suggestStack($top, $platforms);
        $title = $this->makeTitle($domains, $top);

        $duration = match ($ans['time_frame'] ?? '3-4w') {
            '1-2w' => '1–2 أسابيع',
            '3-4w' => '3–4 أسابيع',
            '5-8w' => '5–8 أسابيع',
            default => '> 8 أسابيع',
        };

        $desc = $this->makeDescription($ans, $top);
        $features = $this->makeFeatures($top, $platforms);
        $milestones = $this->makeMilestones($ans['time_frame'] ?? '3-4w', $top);
        $risks = $this->makeRisks($top);
        $metrics = $this->makeMetrics($top);
        $extensions = $this->makeExtensions($top);
        $datasets = $this->suggestDatasets($top, (string) ($ans['data_sources'] ?? ''));

        $notes = array_filter([
            ! empty($ans['constraints']) ? 'قيود: '.$ans['constraints'] : null,
            ! empty($ans['learning_goals']) ? 'أهداف التعلّم: '.$ans['learning_goals'] : null,
            ! empty($ans['deliverables']) ? 'المخرجات المتوقعة: '.$ans['deliverables'] : null,
        ]);

        return [
            'title' => $title,
            'description' => $desc,
            'duration' => $duration,
            'platforms' => $platforms,
            'tech_stack' => $stack,
            'features' => $features,
            'milestones' => $milestones,
            'risks' => $risks,
            'metrics' => $metrics,
            'datasets' => $datasets,
            'extensions' => $extensions,
            'notes' => $notes,
        ];
    }

    /* ===========================
     *   توابع مساعدة (محلي)
     * =========================== */
    protected function traitsFromDist(array $dist): array
    {
        $cfg = config('personality.traits', []);

        return ! empty($cfg) ? $cfg : array_keys($dist);
    }

    protected function topTraits(array $dist, int $k = 3): array
    {
        arsort($dist);

        return array_slice(array_keys($dist), 0, $k);
    }

    protected function suggestStack(array $top, array $platforms): array
    {
        $stack = [];
        $web = in_array('web', $platforms, true);
        $mobile = in_array('mobile', $platforms, true);
        $desktop = in_array('desktop', $platforms, true);

        if ($web) {
            $stack = array_merge($stack, [
                'Laravel', 'Node.js (Express)', 'Django', 'FastAPI',
                'React', 'Vue', 'Next.js', 'Nuxt',
                'MySQL', 'PostgreSQL', 'MongoDB', 'Redis (Caching)',
                'Bootstrap', 'Tailwind CSS',
                'GraphQL (Apollo/Helix)',
            ]);
        }
        if ($mobile) {
            $stack = array_merge($stack, [
                'Flutter', 'React Native', 'SQLite (Mobile)', 'Firebase (Auth/DB/Push)',
            ]);
        }
        if ($desktop) {
            $stack = array_merge($stack, [
                'Electron', '.NET MAUI',
            ]);
        }

        if (in_array('CRE', $top, true)) {
            $stack = array_merge($stack, ['Tailwind CSS', 'Material UI', 'Ant Design', 'Framer Motion']);
        }
        if (in_array('ANL', $top, true)) {
            $stack = array_merge($stack, ['Pandas', 'NumPy', 'FastAPI (خدمة تحليلية)', 'Airflow (Jobs)']);
        }
        if (in_array('EXP', $top, true)) {
            $stack = array_merge($stack, ['Next.js (SSR/ISR)', 'Nuxt (SSR)', 'tRPC', 'Supabase']);
        }
        if (in_array('ORG', $top, true)) {
            $stack = array_merge($stack, ['PHPUnit', 'Pest', 'Jest', 'Vitest', 'Cypress', 'GitHub Actions (CI/CD)']);
        }
        if (in_array('COL', $top, true)) {
            $stack = array_merge($stack, ['Socket.io', 'Pusher', 'WebSockets', 'Firebase Cloud Messaging']);
        }
        if (in_array('ARC', $top, true)) {
            $stack = array_merge($stack, ['Docker', 'Docker Compose', 'Nginx', 'Traefik', 'Kubernetes (لاحقاً)']);
        }
        if (in_array('IMP', $top, true)) {
            $stack = array_merge($stack, ['Vite', 'Laravel Breeze/Jetstream', 'Prisma أو Eloquent']);
        }

        return array_values(array_unique(array_filter($stack, fn ($s) => is_string($s) && $s !== '')));
    }

    protected function makeTitle(array $domains, array $top): string
    {
        $d = $domains[0] ?? 'Web';
        $map = [
            'ANL' => 'Insight', 'IMP' => 'Builder', 'EXP' => 'Explorer',
            'CRE' => 'Muse', 'ORG' => 'Planner', 'COL' => 'Collab', 'ARC' => 'Architect',
        ];
        $suffix = $map[$top[0] ?? 'ANL'] ?? 'Project';

        return "Smart {$d} {$suffix}";
    }

    protected function makeDescription(array $ans, array $top): string
    {
        $tuser = ! empty($ans['target_user']) ? $ans['target_user'] : 'المستخدمين المستهدفين';
        $prob = ! empty($ans['problem']) ? $ans['problem'] : 'مشكلة ضمن مجال الاهتمام';

        return "منظومة عملية تركّز على {$tuser} لحل {$prob}. التصميم يستلهم من سماتك العليا (".
               implode(', ', $top).') لضمان توازن التحدّي مع مهاراتك.';
    }

    protected function makeFeatures(array $top, array $platforms): array
    {
        $fx = [
            'ANL' => ['لوحة مؤشرات تحليلية', 'تقارير قابلة للتصدير CSV/PDF'],
            'IMP' => ['MVP سريع', 'لوحة مهام/كانبان', 'اختبارات وحدة أساسية'],
            'EXP' => ['تكامل API خارجي', 'تجارب LLM/Embeddings', 'Sandbox للتجارب'],
            'CRE' => ['UI/UX أنيق', 'ثيم ليلي/فاتح', 'محرّك قوالب للمحتوى'],
            'ORG' => ['أدوار وصلاحيات', 'توثيق داخل التطبيق', 'نسخ احتياطي للبيانات'],
            'COL' => ['مساحات عمل مشتركة', 'تعليقات ومناقشات', 'إشعارات فورية'],
            'ARC' => ['طبقات واضحة/خدمات منفصلة', 'Caching', 'Migrations/Seeders مرتّبة'],
        ];
        $base = ['مصادقة المستخدمين', 'إدارة بيانات أساسية (CRUD)'];
        if (in_array('mobile', $platforms)) {
            $base[] = 'تطبيق Flutter للواجهات الأساسية';
        }

        $bag = $base;
        foreach ($top as $t) {
            $bag = array_merge($bag, $fx[$t] ?? []);
        }

        return array_values(array_unique(array_slice($bag, 0, 10)));
    }

    protected function makeMilestones(string $tf, array $top): array
    {
        $m = [
            '1-2w' => ['أسبوع 1: تصميم DB + Auth', 'أسبوع 2: MVP + ميزتان أساسيتان'],
            '3-4w' => ['أسبوع 1: بنية + Auth', 'أسبوع 2: الميزات الأساسية', 'أسبوع 3: التحليلات/التكامل', 'أسبوع 4: تحسينات/اختبار/توثيق'],
            '5-8w' => ['مرحلة 1: البنية/المصادقة', 'مرحلة 2: الميزات الأساسية', 'مرحلة 3: AI/تحليلات', 'مرحلة 4: أداء/DevOps', 'مرحلة 5: توثيق/عرض'],
            '>8w' => ['تخطيط متعدد المراحل', 'إصدار Alpha/Beta', 'اختبارات قابلية استخدام', 'تحسين الأداء والتوسّع'],
        ];

        return $m[$tf] ?? $m['3-4w'];
    }

    protected function makeRisks(array $top): array
    {
        $r = ['اتساع النطاق', 'تعقيد المتطلبات', 'محدودية البيانات'];
        if (in_array('EXP', $top)) {
            $r[] = 'عدم استقرار واجهات APIs التجريبية';
        }
        if (in_array('ARC', $top)) {
            $r[] = 'تعقيد بنية الخدمات المتعددة';
        }
        if (in_array('ANL', $top)) {
            $r[] = 'تحيّز/نظافة البيانات';
        }

        return $r;
    }

    protected function makeMetrics(array $top): array
    {
        $m = ['الإنجاز مقابل الخطة', 'رضا المستخدم', 'زمن الاستجابة'];
        if (in_array('ANL', $top)) {
            $m[] = 'دقة/MAE لنماذج التنبؤ';
        }
        if (in_array('CRE', $top)) {
            $m[] = 'مقياس سهولة الاستخدام (SUS)';
        }
        if (in_array('COL', $top)) {
            $m[] = 'نسبة المشاركة والتعاون';
        }

        return $m;
    }

    protected function makeExtensions(array $top): array
    {
        $e = ['تعدد اللغات', 'لوحة إدارة متقدمة', 'نظام إضافات/Plugins'];
        if (in_array('EXP', $top)) {
            $e[] = 'وضع تجارب A/B';
        }
        if (in_array('ARC', $top)) {
            $e[] = 'تجزئة الخدمات (Microservices) لاحقاً';
        }

        return $e;
    }

    protected function suggestDatasets(array $top, string $hint = ''): array
    {
        $d = [];
        if ($hint) {
            $d[] = $hint;
        }
        if (in_array('ANL', $top)) {
            $d[] = 'بيانات زمنية/سلوكية بسيطة (CSV)';
        }
        if (in_array('EXP', $top)) {
            $d[] = 'تكامل API عام (خرائط/أخبار/كتب)';
        }

        return array_values(array_unique($d));
    }

    /* ===========================
     *   أدوات مساعدة عامة (Parsing)
     * =========================== */
    protected function parseJson(string $text): ?array
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $clean = $this->stripControlCharsSafely($text);

        // ```json ... ``` أو ``` ... ```
        if (preg_match('/```json(.*?)```/is', $clean, $m)) {
            $clean = trim($m[1]);
        } elseif (preg_match('/```(.*?)```/is', $clean, $m)) {
            $clean = trim($m[1]);
        }

        // لو مغلّف كسلسلة كاملة: "{...}"
        if (preg_match('/^\s*"\{.*\}"\s*$/s', $clean)) {
            $clean = substr($clean, 1, -1);
            $clean = stripcslashes($clean);
        }

        // محاولة مباشرة
        $data = json_decode($clean, true);
        if (is_array($data)) {
            return $data;
        }

        // double-encoded (decode أول يرجّع string)
        $once = json_decode($clean, true);
        if (is_string($once)) {
            $data = json_decode($once, true);
            if (is_array($data)) {
                return $data;
            }
        } elseif (is_array($once)) {
            return $once; // [ {...} ]
        }

        // اقتنص أول كتلة متوازنة ثم أصلح
        $balanced = $this->extractBalancedJson($clean);
        if ($balanced) {
            $data = json_decode($balanced, true);
            if (is_array($data)) {
                return $data;
            }

            $fixed = $this->repairJson($balanced);
            $data = json_decode($fixed, true);
            if (is_array($data)) {
                return $data;
            }

            $once = json_decode($balanced, true);
            if (is_string($once)) {
                $data = json_decode($once, true);
                if (is_array($data)) {
                    return $data;
                }
            }
        }

        // إصلاح شامل
        $fixed = $this->repairJson($clean);
        $data = json_decode($fixed, true);
        if (is_array($data)) {
            return $data;
        }

        \Log::warning('parseJson: failed to decode', [
            'json_error' => json_last_error_msg(),
            'head' => mb_substr($clean, 0, 300, 'UTF-8'),
        ]);

        return null;
    }

    protected function repairJson(string $s): string
    {
        $s = $this->stripControlCharsSafely($s);

        // احذف الفواصل المتدلية خارج السلاسل
        $out = '';
        $inStr = false;
        $esc = false;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $ch = $s[$i];

            if ($inStr) {
                $out .= $ch;
                if ($esc) {
                    $esc = false;

                    continue;
                }
                if ($ch === '\\') {
                    $esc = true;

                    continue;
                }
                if ($ch === '"') {
                    $inStr = false;

                    continue;
                }

                continue;
            }

            if ($ch === '"') {
                $inStr = true;
                $out .= $ch;

                continue;
            }

            if ($ch === ',' && $i + 1 < $len) {
                $nextNonWs = $this->nextNonWhitespace($s, $i + 1);
                if ($nextNonWs !== null) {
                    $nch = $s[$nextNonWs];
                    if ($nch === '}' || $nch === ']') {
                        continue; // تخلّص من trailing comma
                    }
                }
            }

            $out .= $ch;
        }

        // أكمل الأقواس المفقودة
        $stack = [];
        $inStr = false;
        $esc = false;
        $repaired = '';
        $len = strlen($out);
        for ($i = 0; $i < $len; $i++) {
            $ch = $out[$i];
            $repaired .= $ch;

            if ($inStr) {
                if ($esc) {
                    $esc = false;

                    continue;
                }
                if ($ch === '\\') {
                    $esc = true;

                    continue;
                }
                if ($ch === '"') {
                    $inStr = false;

                    continue;
                }

                continue;
            }

            if ($ch === '"') {
                $inStr = true;

                continue;
            }

            if ($ch === '{' || $ch === '[') {
                $stack[] = $ch;
            }
            if ($ch === '}' || $ch === ']') {
                $last = end($stack);
                if (($ch === '}' && $last === '{') || ($ch === ']' && $last === '[')) {
                    array_pop($stack);
                }
            }
        }

        while (! empty($stack)) {
            $open = array_pop($stack);
            $repaired .= ($open === '{') ? '}' : ']';
        }

        return $repaired;
    }

    protected function stripControlCharsSafely(string $s): string
    {
        // BOM + NBSP + ZWSP (بدون حذف \n \r \t)
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s);
        $s = str_replace(["\xC2\xA0"], ' ', $s);
        $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s);

        return trim($s);
    }

    protected function nextNonWhitespace(string $s, int $pos): ?int
    {
        $len = strlen($s);
        for ($i = $pos; $i < $len; $i++) {
            $c = $s[$i];
            if ($c !== ' ' && $c !== "\n" && $c !== "\r" && $c !== "\t") {
                return $i;
            }
        }

        return null;
    }

    protected function extractBalancedJson(string $s): ?string
    {
        $start = strpos($s, '{');
        if ($start === false) {
            return null;
        }
        $depth = 0;
        $inStr = false;
        $esc = false;
        $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $ch = $s[$i];
            if ($inStr) {
                if ($esc) {
                    $esc = false;

                    continue;
                }
                if ($ch === '\\') {
                    $esc = true;

                    continue;
                }
                if ($ch === '"') {
                    $inStr = false;

                    continue;
                }

                continue;
            }
            if ($ch === '"') {
                $inStr = true;

                continue;
            }
            if ($ch === '{') {
                $depth++;
            }
            if ($ch === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($s, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    protected function durationInfo(?string $timeFrame, ?string $specDuration): array
    {
        $map = [
            '1-2w' => [7, 14, '7–14 يوم (≈ أسبوع–أسبوعين)'],
            '3-4w' => [21, 28, '21–28 يوم (≈ 3–4 أسابيع)'],
            '5-8w' => [35, 56, '35–56 يوم (≈ 5–8 أسابيع)'],
            '>8w' => [60, null, '> 60 يوم (أكثر من 8 أسابيع)'],
        ];

        if (isset($map[$timeFrame])) {
            [$min, $max, $label] = $map[$timeFrame];
            $avg = is_null($max) ? $min : (int) round(($min + $max) / 2);

            return [
                'duration_days_min' => $min,
                'duration_days_max' => $max,
                'duration_days_label' => $label,
                'duration_days' => $avg,
            ];
        }

        return [
            'duration_days_min' => null,
            'duration_days_max' => null,
            'duration_days_label' => $specDuration ?: 'غير محددة',
            'duration_days' => null,
        ];
    }

    protected function normalizeSpec(array $spec): array
    {
        $defaults = [
            'title' => 'Untitled Project',
            'description' => 'وصف موجز للمشروع.',
            'duration' => '3–4 أسابيع',
            'platforms' => [],
            'tech_stack' => [],
            'features' => [],
            'milestones' => [],
            'risks' => [],
            'metrics' => [],
            'datasets' => [],
            'extensions' => [],
            'notes' => [],
        ];

        $out = array_merge($defaults, $spec);

        foreach (['platforms', 'tech_stack', 'features', 'milestones', 'risks', 'metrics', 'datasets', 'extensions', 'notes'] as $k) {
            $v = $out[$k];
            if (! is_array($v)) {
                $v = $v ? [$v] : [];
            }
            $v = array_values(array_unique(array_filter(array_map('strval', $v))));
            $out[$k] = $v;
        }

        $out['title'] = (string) $out['title'];
        $out['description'] = (string) $out['description'];
        $out['duration'] = (string) $out['duration'];

        return $out;
    }
}
