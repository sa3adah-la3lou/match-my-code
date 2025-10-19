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
        // جرّب AI
        $spec = $this->tryAI($distribution, $answers);
        if (!empty($spec['title'])) {
            $spec = $this->normalizeSpec($spec);
            $spec = array_merge($spec, $this->durationInfo($answers['time_frame'] ?? null, $spec['duration'] ?? null), $this->difficultyInfo($answers['difficulty'] ?? null));
            return $spec;
        }

        // محلي
        $spec = $this->normalizeSpec($this->generateLocal($distribution, $answers));
        $spec = array_merge($spec, $this->durationInfo($answers['time_frame'] ?? null, $spec['duration'] ?? null), $this->difficultyInfo($answers['difficulty'] ?? null));
        return $spec;
    }

    protected function difficultyInfo(?string $difficulty): array
{
    // عدّل القيم كما يناسبك
    $mapText = [
        'beginner'     => 'مبتدئ',
        'intermediate' => 'متوسط',
        'advanced'     => 'متقدم',
    ];
    $mapScore = [
        'beginner'     => '2 / 5',
        'intermediate' => '3 / 5',
        'advanced'     => '4 / 5',
    ];

    $key = $difficulty ?: 'intermediate';
    return [
        'difficulty'       => $mapText[$key]  ?? 'متوسط',
        'difficulty_score' => $mapScore[$key] ?? '3 / 5',
    ];
}




    /* ===========================
     *      الذكاء الاصطناعي
     * =========================== */
    protected function tryAI(array $dist, array $ans): array
    {
        if (!$this->ai->isReady()) return [];

        // نبني prompt موحّد (زي اللي شغال عندك) + system بسيط
        $jsonSchema = <<<JSON
    {
    "title": "string",
    "description": "string",
    "duration": "string",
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

        $system = 'You are a senior software mentor. Return ONLY valid JSON per the schema. Arabic language.';
        $prompt = "Personality distribution (0–100): ".json_encode($dist, JSON_UNESCAPED_UNICODE).
                "\nAnswers: ".json_encode($ans, JSON_UNESCAPED_UNICODE).
                "\nIMPORTANT: Return JSON only, matching this schema (Arabic):\n".$jsonSchema;

        $resp = $this->ai->complete($prompt, $system);    
        if (!$resp['ok'] || empty($resp['content'])) {
            // رجّع raw/logs لمزيد من التشخيص إن لزم
            return [];
        }

        $spec = $this->parseJson($resp['content']);
        return is_array($spec) ? $spec : [];
    }


    /* ===========================
     *   التوليد المحلي (بديل)
     * =========================== */

    protected function generateLocal(array $dist, array $ans): array
    {
        $traits  = $this->traitsFromDist($dist);
        $top     = $this->topTraits($dist, 3);
        $domains = !empty($ans['domain_interests']) ? array_values($ans['domain_interests']) : ['Web'];
        $platforms = !empty($ans['platforms']) ? array_values($ans['platforms']) : ['web'];
        $stack   = !empty($ans['tech_stack']) ? array_values($ans['tech_stack']) : $this->suggestStack($top, $platforms);
        $title   = $this->makeTitle($domains, $top);

        $duration = match ($ans['time_frame'] ?? '3-4w') {
            '1-2w' => '1–2 أسابيع',
            '3-4w' => '3–4 أسابيع',
            '5-8w' => '5–8 أسابيع',
            default => '> 8 أسابيع',
        };

        $desc      = $this->makeDescription($ans, $top);
        $features  = $this->makeFeatures($top, $platforms);
        $milestones= $this->makeMilestones($ans['time_frame'] ?? '3-4w', $top);
        $risks     = $this->makeRisks($top);
        $metrics   = $this->makeMetrics($top);
        $extensions= $this->makeExtensions($top);
        $datasets  = $this->suggestDatasets($top, (string)($ans['data_sources'] ?? ''));

        $notes = array_filter([
            !empty($ans['constraints'])    ? 'قيود: ' . $ans['constraints'] : null,
            !empty($ans['learning_goals']) ? 'أهداف التعلّم: ' . $ans['learning_goals'] : null,
            !empty($ans['deliverables'])   ? 'المخرجات المتوقعة: ' . $ans['deliverables'] : null,
        ]);

        return [
            'title'        => $title,
            'description'  => $desc,
            'duration'     => $duration,
            'platforms'    => $platforms,
            'tech_stack'   => $stack,
            'features'     => $features,
            'milestones'   => $milestones,
            'risks'        => $risks,
            'metrics'      => $metrics,
            'datasets'     => $datasets,
            'extensions'   => $extensions,
            'notes'        => $notes,
        ];
    }

    /* ===========================
     *   توابع مساعدة (محلي)
     * =========================== */

    protected function traitsFromDist(array $dist): array
    {
        // لو ما عندك config/personality.php نقرأ المفاتيح من التوزيع
        $cfg = config('personality.traits', []);
        return !empty($cfg) ? $cfg : array_keys($dist);
    }

    protected function topTraits(array $dist, int $k=3): array
    {
        arsort($dist);
        return array_slice(array_keys($dist), 0, $k);
    }

/**
 * تقترح حزمة تقنيات أوسع حسب المنصّات والسمات العليا.
 *
 * $top  : أعلى سمات شخصية (مثلاً ['ANL','CRE','COL'])
 * $platforms: ['web','mobile','desktop']
 */
protected function suggestStack(array $top, array $platforms): array
{
    $stack   = [];
    $web     = in_array('web', $platforms, true);
    $mobile  = in_array('mobile', $platforms, true);
    $desktop = in_array('desktop', $platforms, true);

    // ———————————————————————
    // 1) أساسيات بحسب المنصّة
    // ———————————————————————
    if ($web) {
        // Backend شائع
        $stack = array_merge($stack, [
            'Laravel', 'Node.js (Express)', 'Django', 'FastAPI'
        ]);

        // Frontend شائع
        $stack = array_merge($stack, [
            'React', 'Vue', 'Next.js', 'Nuxt'
        ]);

        // قواعد بيانات
        $stack = array_merge($stack, [
            'MySQL', 'PostgreSQL', 'MongoDB', 'Redis (Caching)'
        ]);

        // الواجهات/الستايل
        $stack = array_merge($stack, [
            'Bootstrap', 'Tailwind CSS'
        ]);

        // API/GraphQL
        $stack[] = 'GraphQL (Apollo/Helix)';
    }

    if ($mobile) {
        $stack = array_merge($stack, [
            'Flutter', 'React Native',
            'SQLite (Mobile)', 'Firebase (Auth/DB/Push)'
        ]);
    }

    if ($desktop) {
        $stack = array_merge($stack, [
            'Electron', '.NET MAUI'
        ]);
    }

    // ———————————————————————
    // 2) تخصيص حسب السمات
    // ———————————————————————
    // CRE: واجهات وتجربة مستخدم
    if (in_array('CRE', $top, true)) {
        $stack = array_merge($stack, [
            'Tailwind CSS', 'Material UI', 'Ant Design', 'Framer Motion'
        ]);
    }

    // ANL: تحليل/علم بيانات وخدمات Python
    if (in_array('ANL', $top, true)) {
        $stack = array_merge($stack, [
            'Pandas', 'NumPy', 'FastAPI (خدمة تحليلية)', 'Airflow (Jobs)'
        ]);
    }

    // EXP: تجارب وتقنيات ناشئة/SSR
    if (in_array('EXP', $top, true)) {
        $stack = array_merge($stack, [
            'Next.js (SSR/ISR)', 'Nuxt (SSR)', 'tRPC', 'Supabase'
        ]);
    }

    // ORG: جودة، اختبارات، CI
    if (in_array('ORG', $top, true)) {
        $stack = array_merge($stack, [
            'PHPUnit', 'Pest', 'Jest', 'Vitest', 'Cypress',
            'GitHub Actions (CI/CD)'
        ]);
    }

    // COL: تعاون/Realtime/Notifications
    if (in_array('COL', $top, true)) {
        $stack = array_merge($stack, [
            'Socket.io', 'Pusher', 'WebSockets', 'Firebase Cloud Messaging'
        ]);
    }

    // ARC: بنية، نشر، DevOps
    if (in_array('ARC', $top, true)) {
        $stack = array_merge($stack, [
            'Docker', 'Docker Compose', 'Nginx', 'Traefik',
            'Kubernetes (لاحقاً)'
        ]);
    }

    // IMP: تنفيذ عملي سريع + أدوات بناء
    if (in_array('IMP', $top, true)) {
        $stack = array_merge($stack, [
            'Vite', 'Laravel Breeze/Jetstream', 'Prisma أو Eloquent'
        ]);
    }

    // ———————————————————————
    // 3) تنسيق وإزالة التكرار مع الحفاظ على الأولوية
    // ———————————————————————
    $stack = array_values(array_unique(array_filter($stack, fn($s) => is_string($s) && $s !== '')));

    return $stack;
}

    protected function makeTitle(array $domains, array $top): string
    {
        $d = $domains[0] ?? 'Web';
        $map = [
            'ANL'=>'Insight', 'IMP'=>'Builder', 'EXP'=>'Explorer',
            'CRE'=>'Muse', 'ORG'=>'Planner', 'COL'=>'Collab', 'ARC'=>'Architect'
        ];
        $suffix = $map[$top[0] ?? 'ANL'] ?? 'Project';
        return "Smart {$d} {$suffix}";
    }

    protected function makeDescription(array $ans, array $top): string
    {
        $tuser = !empty($ans['target_user']) ? $ans['target_user'] : 'المستخدمين المستهدفين';
        $prob  = !empty($ans['problem']) ? $ans['problem'] : 'مشكلة ضمن مجال الاهتمام';
        return "منظومة عملية تركّز على {$tuser} لحل {$prob}. التصميم يستلهم من سماتك العليا (".
               implode(', ', $top).") لضمان توازن التحدّي مع مهاراتك.";
    }

    protected function makeFeatures(array $top, array $platforms): array
    {
        $fx = [
            'ANL'=>['لوحة مؤشرات تحليلية','تقارير قابلة للتصدير CSV/PDF'],
            'IMP'=>['MVP سريع','لوحة مهام/كانبان','اختبارات وحدة أساسية'],
            'EXP'=>['تكامل API خارجي','تجارب LLM/Embeddings','Sandbox للتجارب'],
            'CRE'=>['UI/UX أنيق','ثيم ليلي/فاتح','محرّك قوالب للمحتوى'],
            'ORG'=>['أدوار وصلاحيات','توثيق داخل التطبيق','نسخ احتياطي للبيانات'],
            'COL'=>['مساحات عمل مشتركة','تعليقات ومناقشات','إشعارات فورية'],
            'ARC'=>['طبقات واضحة/خدمات منفصلة','Caching','Migrations/Seeders مرتّبة'],
        ];
        $base = ['مصادقة المستخدمين','إدارة بيانات أساسية (CRUD)'];
        if (in_array('mobile', $platforms)) $base[] = 'تطبيق Flutter للواجهات الأساسية';

        $bag = $base;
        foreach ($top as $t) $bag = array_merge($bag, $fx[$t] ?? []);
        return array_values(array_unique(array_slice($bag, 0, 10)));
    }

    protected function makeMilestones(string $tf, array $top): array
    {
        $m = [
            '1-2w'=>['أسبوع 1: تصميم DB + Auth','أسبوع 2: MVP + ميزتان أساسيتان'],
            '3-4w'=>['أسبوع 1: بنية + Auth','أسبوع 2: الميزات الأساسية','أسبوع 3: التحليلات/التكامل','أسبوع 4: تحسينات/اختبار/توثيق'],
            '5-8w'=>['مرحلة 1: البنية/المصادقة','مرحلة 2: الميزات الأساسية','مرحلة 3: AI/تحليلات','مرحلة 4: أداء/DevOps','مرحلة 5: توثيق/عرض'],
            '>8w'=>['تخطيط متعدد المراحل','إصدار Alpha/Beta','اختبارات قابلية استخدام','تحسين الأداء والتوسّع'],
        ];
        return $m[$tf] ?? $m['3-4w'];
    }

    protected function makeRisks(array $top): array
    {
        $r = ['اتساع النطاق','تعقيد المتطلبات','محدودية البيانات'];
        if (in_array('EXP', $top)) $r[] = 'عدم استقرار واجهات APIs التجريبية';
        if (in_array('ARC', $top)) $r[] = 'تعقيد بنية الخدمات المتعددة';
        if (in_array('ANL', $top)) $r[] = 'تحيّز/نظافة البيانات';
        return $r;
    }

    protected function makeMetrics(array $top): array
    {
        $m = ['الإنجاز مقابل الخطة','رضا المستخدم','زمن الاستجابة'];
        if (in_array('ANL', $top)) $m[] = 'دقة/MAE لنماذج التنبؤ';
        if (in_array('CRE', $top)) $m[] = 'مقياس سهولة الاستخدام (SUS)';
        if (in_array('COL', $top)) $m[] = 'نسبة المشاركة والتعاون';
        return $m;
    }

    protected function makeExtensions(array $top): array
    {
        $e = ['تعدد اللغات','لوحة إدارة متقدمة','نظام إضافات/Plugins'];
        if (in_array('EXP', $top)) $e[] = 'وضع تجارب A/B';
        if (in_array('ARC', $top)) $e[] = 'تجزئة الخدمات (Microservices) لاحقاً';
        return $e;
    }

    protected function suggestDatasets(array $top, string $hint=''): array
    {
        $d = [];
        if ($hint) $d[] = $hint;
        if (in_array('ANL', $top)) $d[] = 'بيانات زمنية/سلوكية بسيطة (CSV)';
        if (in_array('EXP', $top)) $d[] = 'تكامل API عام (خرائط/أخبار/كتب)';
        return array_values(array_unique($d));
    }

    /* ===========================
     *   أدوات مساعدة عامة
     * =========================== */

    protected function parseJson(string $text): ?array
    {
        // يحاول يقرأ JSON مباشرة أو داخل كود بلوك
        $clean = trim($text);

        // لو كان داخل ```json ... ```
        if (preg_match('/```json(.*?)```/is', $clean, $m)) {
            $clean = trim($m[1]);
        }

        // قص من أول { إلى آخر }
        $first = strpos($clean, '{');
        $last  = strrpos($clean, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $clean = substr($clean, $first, $last - $first + 1);
        }

        $json = json_decode($clean, true);
        return is_array($json) ? $json : null;
    }

    protected function durationInfo(?string $timeFrame, ?string $specDuration): array
    {
        $map = [
            '1-2w' => [7, 14, '7–14 يوم (≈ أسبوع–أسبوعين)'],
            '3-4w' => [21, 28, '21–28 يوم (≈ 3–4 أسابيع)'],
            '5-8w' => [35, 56, '35–56 يوم (≈ 5–8 أسابيع)'],
            '>8w'  => [60, null, '> 60 يوم (أكثر من 8 أسابيع)'],
        ];

        if (isset($map[$timeFrame])) {
            [$min, $max, $label] = $map[$timeFrame];
            $avg = is_null($max) ? $min : (int) round(($min + $max)/2);
            return [
                'duration_days_min'   => $min,
                'duration_days_max'   => $max,
                'duration_days_label' => $label,
                'duration_days'       => $avg,
            ];
        }

        return [
            'duration_days_min'   => null,
            'duration_days_max'   => null,
            'duration_days_label' => $specDuration ?: 'غير محددة',
            'duration_days'       => null,
        ];
    }



    protected function normalizeSpec(array $spec): array
    {
        // تأكد من وجود كل المفاتيح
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

        // قوائم: ضمني مصفوفات strings
        foreach (['platforms','tech_stack','features','milestones','risks','metrics','datasets','extensions','notes'] as $k) {
            $v = $out[$k];
            if (!is_array($v)) $v = $v ? [$v] : [];
            // لمنع عناصر فاضية/مكررة
            $v = array_values(array_unique(array_filter(array_map('strval', $v))));
            $out[$k] = $v;
        }

        $out['title']       = (string) $out['title'];
        $out['description'] = (string) $out['description'];
        $out['duration']    = (string) $out['duration'];

        return $out;
    }
}
