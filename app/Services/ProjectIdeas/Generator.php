<?php

namespace App\Services\ProjectIdeas;

use Illuminate\Support\Arr;

class Generator
{
    public function __construct(
        private Provider $provider,
    ) {}

    public function generate(array $params): array
    {
        $weights = Arr::get($params, 'weights', []);         // أوزان السمات (اختياري)
        $traits = Arr::get($params, 'traits', []);          // سمات المستخدم (اختياري)
        $duration = (int) Arr::get($params, 'duration_days', 30);
        $ideasCount = max(3, (int) Arr::get($params, 'ideas_count', 5)); // عدد الأفكار

        // ملاحظة: غيّر الـ schema ليسمح بمصفوفة أفكار
        $jsonSchema = <<<JSON
    [
    {
        "title": "string - concise Arabic title",
        "description": "string - Arabic, ~2 sentences (<= 300 chars)",
        "duration_days": $duration,
        "features": ["string","string","string","string","string"],
        "tech_stack": ["string","string","string"],
        "difficulty": 2,
        "rationale": "string - why this fits an equal balance of seven traits"
    }
    ]
    JSON;

        // زاوية عشوائية خفيفة لزيادة التنوّع بين الطلبات
        $angles = [
            'ركّز على التعلم بالممارسة وmini-demos أسبوعية',
            'ادمج اختبارًا ذاتيًا أسبوعيًا وقياسًا للأثر',
            'اعتمد بنية وحدات صغيرة micro-projects تتراكم',
            'أدرج بدائل خفيفة للأجهزة الضعيفة أو بدون إنترنت',
            'اهتم بقابلية العرض demo-ready في نهاية الشهر',
        ];
        $angle = $angles[random_int(0, count($angles) - 1)];

        $tracks = [
            'الشبكات', 'أنظمة التشغيل', 'قواعد البيانات', 'تطوير الويب',
            'الأمن السيبراني', 'الحوسبة السحابية/DevOps', 'الأتمتة والسكربتات', 'الدعم الفني',
        ];
        shuffle($tracks); // لتغيير ترتيب المسارات كل مرة
        $tracksList = implode(', ', $tracks); // إصلاح: لا يمكن استدعاء implode مباشرة داخل heredoc

        // صياغة ملاحظة الأوزان: إذا لم تُمرَّر أوزان نطلب توازنًا متساويًا، وإلا نمرّرها كإرشاد دون إرجاعها
        if (is_array($weights) && ! empty($weights)) {
            // نحولها إلى "trait:weight" مفصولة بفواصل
            $weightsPairs = [];
            foreach ($weights as $k => $v) {
                $weightsPairs[] = "{$k}:{$v}";
            }
            $weightsNote = 'استخدم الأوزان النسبية التالية لتوجيه الاختيار دون إرجاعها في الناتج: ['.implode(', ', $weightsPairs).'].';
        } else {
            $weightsNote = 'اعتبر توازناً متساوياً لسمات الشخصية السبعة (ANL, IMP, EXP, CRE, ORG, COL, ARC) ولا تُرجِع الأوزان أو تفاصيلها.';
        }

        // تمرير السمات إن وُجدت لتخصيص الأفكار (دون طلب إظهارها في الناتج)
        $traitsNote = '';
        if (is_array($traits) && ! empty($traits)) {
            // سنعرضها كنص مرجعي للمولّد فقط
            $traitsList = [];
            foreach ($traits as $k => $v) {
                // نقبل إما قائمة أسماء سمات أو قاموس اسم=>قيمة
                $traitsList[] = is_string($k) ? "{$k}:{$v}" : (string) $v;
            }
            $traitsNote = 'مراعاة السمات/الاهتمامات التالية عند توليد الأفكار (لا تُرجِعها في الناتج): ['.implode(', ', $traitsList).'].';
        }

        $prompt = <<<PROMPT
    أنت مساعد يقترح مشاريع تعليمية لطلاب تكنولوجيا المعلومات (IT) تُنجَز خلال شهر ($duration يومًا).
    المطلوب: أفكار مناسبة لمستوى مبتدئ-متوسط، قابلة للتنفيذ عمليًا بأدوات شائعة.
    $weightsNote
    $traitsNote

    التوجيهات:
    - اختر أفكارًا متنوعة تغطي مسارات مختلفة من IT مثل: {$tracksList}.
    - قدّم {$ideasCount} أفكار **مختلفة بوضوح** (لا تكرار في العناوين أو المخرجات أو التِقنيات الأساسية).
    - لكل فكرة: الأهداف التعليمية المختصرة، خطة عمل موزّعة زمنيًا ضمن الوصف، ومخرجات قابلة للعرض.
    - اقترح أدوات مناسبة.
    - اجعل معايير التقييم قابلة للقياس.
    - $angle
    - تجنّب أي محتوى خارج IT وأي إشارة لأوزان/سمات في الناتج.

    IMPORTANT:
    - أعِد الناتج بصيغة JSON فقط (بدون أي نص خارجي) وفق المخطط التالي وبالعربية:
    {$jsonSchema}
    PROMPT;

        // مرّر الإعدادات (بدون named args)
        $result = $this->provider->complete($prompt);
        $txt = $result['text'] ?? null;
        $meta = [
            'status' => $result['status'] ?? 'ERR',
            'tokens_used' => $result['tokens_used'] ?? null,
            'latency_ms' => $result['latency_ms'] ?? null,
        ];

        $data = $this->parseJsonFlexible($txt);

        if (! is_array($data)) {
            return $this->mockProject();
        }             // فشل
        if (array_is_list($data) === false) {
            $data = [$data];
        }            // لو رجع عنصرًا واحدًا

        // نقيّم ونختار أفضل فكرة (أو أرجِع الأولى كخيار سريع)
        $best = $this->pickBest($data);

        return [
            'title' => (string) ($best['title'] ?? 'مشروع تعلّمي'),
            'description' => (string) ($best['description'] ?? ''),
            'duration_days' => (int) ($best['duration_days'] ?? $duration),
            'features' => array_values((array) ($best['features'] ?? [])),
            'tech_stack' => array_values((array) ($best['tech_stack'] ?? [])),
            'difficulty' => (int) ($best['difficulty'] ?? 2),
            'rationale' => (string) ($best['rationale'] ?? ''),
            '_source' => $this->provider->name(),
            '_meta' => $meta,
        ];
    }

    private function pickBest(array $ideas): array
    {
        $seenTitles = [];
        $best = null;
        $bestScore = -INF;

        foreach ($ideas as $idea) {
            $title = mb_strtolower(trim((string) ($idea['title'] ?? '')));
            if ($title === '' || isset($seenTitles[$title])) {
                continue;
            }
            $seenTitles[$title] = true;

            $features = array_map('mb_strtolower', array_values((array) ($idea['features'] ?? [])));
            $tech = array_map('mb_strtolower', array_values((array) ($idea['tech_stack'] ?? [])));
            $desc = (string) ($idea['description'] ?? '');

            // نقاط التنوّع
            $score = 0;
            $score += min(5, count(array_unique($features))) * 2; // تنوّع الميزات
            $score += min(3, count(array_unique($tech)));         // تنوّع تقني
            $score += (mb_strlen($desc) >= 120) ? 1.5 : 0;        // وصف كافٍ
            $score += (preg_match('/خطة|أسبوع|مرحلة|اليوم/i', $desc)) ? 1 : 0; // وجود تقسيم زمني

            // تقنيات «سهلة/شائعة» تكسب نقاطًا طفيفة
            $common = ['mysql', 'sqlite', 'laravel', 'flask', 'node', 'express', 'react', 'bootstrap', 'docker', 'git'];
            $score += count(array_intersect($tech, $common)) * 0.5;

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $idea;
            }
        }

        return $best ?: ($ideas[0] ?? []);
    }

    private function mockProject(): array
    {
        return [
            'title' => 'منصة إدارة ملاحظات طلابية',
            'description' => 'تطبيق ويب بسيط لتدوين الملاحظات وتنظيمها ومشاركتها ضمن مجموعات دراسية، مع تصنيف وبحث سريع.',
            'duration_days' => 30,
            'features' => [
                'تسجيل/تسجيل دخول',
                'إنشاء ملاحظة مع وسم/تصنيف',
                'مشاركة ملاحظة داخل مجموعة',
                'بحث لحظي',
                'تصدير PDF بسيط',
            ],
            'tech_stack' => ['Laravel', 'MySQL', 'Bootstrap'],
            'difficulty' => 2,
            'rationale' => 'يوزّع المهام بين تحليل بسيط، تنفيذ، تنظيم، وتعاون بشكل متوازن.',
            '_source' => 'mock',
        ];
    }

    /** يلتقط أول JSON صالح حتى لو فيه نص زائد */
    private function parseJsonFlexible(?string $txt): ?array
    {
        if (! is_string($txt) || trim($txt) === '') {
            return null;
        }

        $clean = trim($txt);
        $clean = preg_replace('/^```json\s*/i', '', $clean);
        $clean = preg_replace('/^```\s*/', '', $clean);
        $clean = preg_replace('/```$/', '', $clean);
        $clean = trim($clean);

        $data = json_decode($clean, true);
        if (is_array($data)) {
            return $data;
        }

        // التقط أول كتلة JSON متوازنة
        $json = $this->extractBalancedJson($clean);
        if ($json) {
            $data = json_decode($json, true);
            if (is_array($data)) {
                return $data;
            }
        }

        // محاولة regex بسيطة
        if (preg_match('/\{.*\}/s', $clean, $m)) {
            $maybe = $m[0];
            $data = json_decode($maybe, true);
            if (is_array($data)) {
                return $data;
            }
        }

        return null;
    }

    private function extractBalancedJson(string $s): ?string
    {
        $start = strpos($s, '{');
        if ($start === false) {
            return null;
        }
        $depth = 0;
        $in = false;
        $esc = false;
        $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $ch = $s[$i];
            if ($in) {
                if ($esc) {
                    $esc = false;

                    continue;
                } if ($ch === '\\') {
                    $esc = true;

                    continue;
                } if ($ch === '"') {
                    $in = false;

                    continue;
                }

continue;
            }
            if ($ch === '"') {
                $in = true;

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
}
